
#!/usr/bin/env python3
"""
CCTV Monitoring Agent
---------------------
On first run: registers itself with Laravel using project_code, saves token.
After that:   uses saved token forever. Cameras fetched from Laravel.
"""

import json, socket, time, logging, os, sys, subprocess
from datetime import datetime

try:
    import requests as http_lib
    USE_REQUESTS = True
except ImportError:
    import urllib.request, urllib.error
    USE_REQUESTS = False

CONFIG_FILE = os.path.join(os.path.dirname(os.path.abspath(__file__)), "config.json")

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler(os.path.join(os.path.dirname(os.path.abspath(__file__)), "agent.log"))
    ]
)
log = logging.getLogger("cctv-agent")

# ─── Config ───────────────────────────────────────────────────────────────────

def load_config():
    if not os.path.exists(CONFIG_FILE):
        print(f"ERROR: config.json not found at {CONFIG_FILE}")
        sys.exit(1)
    with open(CONFIG_FILE, "r") as f:
        return json.load(f)

def save_config(config):
    with open(CONFIG_FILE, "w") as f:
        json.dump(config, f, indent=2)

# ─── HTTP helpers ─────────────────────────────────────────────────────────────

def http_post(url, payload, headers, timeout=10):
    body = json.dumps(payload)
    try:
        if USE_REQUESTS:
            resp = http_lib.post(url, data=body, headers=headers, timeout=timeout)
            return resp.status_code, resp.json()
        else:
            req = urllib.request.Request(url, data=body.encode(), headers=headers, method="POST")
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.status, json.loads(r.read().decode())
    except Exception as e:
        return 0, {"error": str(e)}

def http_get(url, headers, timeout=10):
    try:
        if USE_REQUESTS:
            resp = http_lib.get(url, headers=headers, timeout=timeout)
            return resp.status_code, resp.json()
        else:
            req = urllib.request.Request(url, headers=headers)
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.status, json.loads(r.read().decode())
    except Exception as e:
        return 0, {"error": str(e)}

# ─── Self-registration ────────────────────────────────────────────────────────

def register(config):
    """
    Called on first run when no token exists yet.
    Sends project_code to Laravel, gets back a token, saves it to config.json.
    Retries forever until it succeeds (handles no internet on boot).
    """
    server       = config["laravel_server"]
    project_code = server.get("project_code")
    url          = server["api_url"].rstrip("/") + "/api/agent/register"

    if not project_code:
        log.error("No project_code in config.json and no token. Cannot register.")
        sys.exit(1)

    log.info(f"First run — registering with project_code: {project_code}")

    headers = {"Content-Type": "application/json", "Accept": "application/json"}
    payload = {
        "project_code": project_code,
        "hostname":     socket.gethostname(),
    }

    while True:
        status, data = http_post(url, payload, headers)

        if status == 200 and data.get("token"):
            token    = data["token"]
            agent_id = data["agent_id"]

            # Save token into config.json — project_code no longer needed
            config["laravel_server"]["agent_token"] = token
            config["agent"] = {"id": agent_id}
            save_config(config)

            log.info(f"Registered! agent_id: {agent_id}")
            log.info("Token saved to config.json.")
            return config

        elif status == 403:
            log.error(f"Invalid project_code '{project_code}'. Check your config.json.")
            sys.exit(1)

        elif status == 409:
            log.warning("Agent already registered for this project. Fetching existing token...")
            # If already registered, ask Laravel for the token again
            recover_url = server["api_url"].rstrip("/") + "/api/agent/recover"
            s2, d2 = http_post(recover_url, payload, headers)
            if s2 == 200 and d2.get("token"):
                config["laravel_server"]["agent_token"] = d2["token"]
                config["agent"] = {"id": d2["agent_id"]}
                save_config(config)
                return config
            log.warning("Could not recover token. Retrying in 10s...")

        else:
            log.warning(f"Registration failed ({status}): {data.get('error','unknown')}. Retrying in 10s...")

        time.sleep(10)

# ─── Camera fetching ──────────────────────────────────────────────────────────

def fetch_cameras(config):
    server = config["laravel_server"]
    url    = server["api_url"].rstrip("/") + "/api/agent/cameras"
    token  = server["agent_token"]
    headers = {"Accept": "application/json", "X-Agent-Token": token}

    while True:
        log.info("Fetching camera list from Laravel...")
        status, data = http_get(url, headers)

        if status == 200:
            cameras = data.get("cameras", [])
            log.info(f"Loaded {len(cameras)} cameras.")
            return cameras
        elif status == 401:
            log.error("Token rejected by server. Re-registering...")
            # Clear token and re-register
            config["laravel_server"].pop("agent_token", None)
            save_config(config)
            config = register(config)
        else:
            log.warning(f"Could not fetch cameras ({status}). Retrying in 10s...")
            time.sleep(10)

# ─── Camera checks ────────────────────────────────────────────────────────────

def check_rtsp_port(ip, port=554, timeout=3):
    start = time.time()
    try:
        sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        sock.settimeout(timeout)
        result = sock.connect_ex((ip, int(port)))
        sock.close()
        return (result == 0), int((time.time() - start) * 1000)
    except Exception:
        return False, 0

def check_http_snapshot(ip, port=80, channel=1, username=None, password=None, timeout=5):
    urls = [
        f"http://{ip}:{port}/ISAPI/Streaming/channels/{channel}01/picture",
        f"http://{ip}:{port}/cgi-bin/snapshot.cgi",
        f"http://{ip}:{port}/snapshot.jpg",
    ]
    start = time.time()
    for url in urls:
        try:
            if USE_REQUESTS:
                from requests.auth import HTTPDigestAuth
                auth = HTTPDigestAuth(username, password) if username else None
                r = http_lib.get(url, auth=auth, timeout=timeout, stream=True)
                if r.status_code == 200 and "image" in r.headers.get("Content-Type",""):
                    return True, int((time.time()-start)*1000)
            else:
                import base64
                req = urllib.request.Request(url)
                if username:
                    creds = base64.b64encode(f"{username}:{password}".encode()).decode()
                    req.add_header("Authorization", f"Basic {creds}")
                with urllib.request.urlopen(req, timeout=timeout) as r:
                    if r.status == 200 and "image" in r.headers.get("Content-Type",""):
                        return True, int((time.time()-start)*1000)
        except Exception:
            continue
    return False, int((time.time()-start)*1000)

def check_ping(ip, timeout=2):
    try:
        start  = time.time()
        param  = "-n" if sys.platform == "win32" else "-c"
        result = subprocess.run(
            ["ping", param, "1", "-W", str(timeout), ip],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=timeout+1
        )
        return result.returncode == 0, int((time.time()-start)*1000)
    except Exception:
        return False, 0

def check_camera(camera):
    ip       = camera["ip"]
    cam_id   = camera["id"]
    name     = camera.get("name", ip)
    method   = camera.get("check_method", "rtsp_port")
    rtsp_port= camera.get("rtsp_port", 554)
    http_port= camera.get("http_port", 80)
    username = camera.get("username")
    password = camera.get("password")
    channel  = camera.get("channel", 1)

    online, latency = False, 0

    if method == "rtsp_port":
        online, latency = check_rtsp_port(ip, rtsp_port)
    elif method == "snapshot":
        online, latency = check_http_snapshot(ip, http_port, channel, username, password)
    elif method == "ping":
        online, latency = check_ping(ip)
    elif method == "rtsp_then_snapshot":
        online, latency = check_rtsp_port(ip, rtsp_port)
        if online and username:
            online, latency = check_http_snapshot(ip, http_port, channel, username, password)

    status = "online" if online else "offline"
    log.info(f"  {'✓' if online else '✗'} {name} ({ip}) — {status} | {latency}ms")

    return {
        "camera_id" : cam_id,
        "status"    : status,
        "latency_ms": latency,
        "checked_at": datetime.utcnow().strftime("%Y-%m-%d %H:%M:%S"),
    }

# ─── Reporting ────────────────────────────────────────────────────────────────

def send_report(config, results):
    server  = config["laravel_server"]
    url     = server["api_url"].rstrip("/") + "/api/agent/camera-status"
    token   = server["agent_token"]
    headers = {"Content-Type":"application/json","Accept":"application/json","X-Agent-Token":token}
    payload = {
        "agent_id"   : config["agent"]["id"],
        "reported_at": datetime.utcnow().strftime("%Y-%m-%d %H:%M:%S"),
        "cameras"    : results,
    }
    status, data = http_post(url, payload, headers)
    if status in (200, 201):
        log.info(f"✓ Report sent ({len(results)} cameras)")
    else:
        log.warning(f"Report failed ({status})")

def send_heartbeat(config):
    server  = config["laravel_server"]
    url     = server["api_url"].rstrip("/") + "/api/agent/heartbeat"
    token   = server["agent_token"]
    headers = {"Content-Type":"application/json","Accept":"application/json","X-Agent-Token":token}
    payload = {"agent_id": config["agent"]["id"], "version": "1.2.0",
               "at": datetime.utcnow().strftime("%Y-%m-%d %H:%M:%S")}
    http_post(url, payload, headers, timeout=5)
    log.debug("Heartbeat sent.")

# ─── Main ─────────────────────────────────────────────────────────────────────

def run():
    config = load_config()

    # First run: no token yet → register with project_code
    if not config.get("laravel_server", {}).get("agent_token"):
        config = register(config)

    interval               = config.get("check_interval_seconds", 30)
    camera_refresh_seconds = config.get("camera_refresh_seconds", 300)
    agent_id               = config["agent"]["id"]

    log.info("=" * 55)
    log.info(f"  CCTV Agent  |  {agent_id}")
    log.info(f"  Server: {config['laravel_server']['api_url']}")
    log.info(f"  Interval: {interval}s  |  Camera refresh: {camera_refresh_seconds}s")
    log.info("=" * 55)

    cameras             = fetch_cameras(config)
    last_heartbeat      = 0
    last_camera_refresh = time.time()

    while True:
        cycle_start = time.time()

        if time.time() - last_camera_refresh >= camera_refresh_seconds:
            fresh = fetch_cameras(config)
            if fresh is not None:
                cameras = fresh
            last_camera_refresh = time.time()

        if not cameras:
            log.warning("No cameras. Waiting for camera refresh...")
            time.sleep(interval)
            continue

        log.info(f"--- Cycle @ {datetime.now().strftime('%H:%M:%S')} ({len(cameras)} cameras) ---")

        results = [check_camera(c) for c in cameras if c.get("enabled", True)]

        online  = sum(1 for r in results if r["status"] == "online")
        offline = sum(1 for r in results if r["status"] == "offline")
        log.info(f"Summary: {online} online, {offline} offline")

        send_report(config, results)

        if time.time() - last_heartbeat >= 60:
            send_heartbeat(config)
            last_heartbeat = time.time()

        time.sleep(max(0, interval - (time.time() - cycle_start)))

if __name__ == "__main__":
    try:
        run()
    except KeyboardInterrupt:
        log.info("Agent stopped.")
    except Exception as e:
        log.critical(f"Agent crashed: {e}", exc_info=True)
        sys.exit(1)