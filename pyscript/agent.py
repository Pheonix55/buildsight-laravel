#!/usr/bin/env python3
"""
CCTV Monitoring Agent
---------------------
On first run: registers itself with Laravel using project_code, saves token.
After that:   uses saved token forever. Cameras fetched from Laravel.
"""

import json, socket, time, logging, os, sys, subprocess, traceback
from datetime import datetime

try:
    import requests as http_lib
    USE_REQUESTS = True
except ImportError:
    import urllib.request, urllib.error
    USE_REQUESTS = False

CONFIG_FILE = os.path.join(os.path.dirname(os.path.abspath(__file__)), "config.json")
LOG_FILE    = os.path.join(os.path.dirname(os.path.abspath(__file__)), "agent.log")

# ─── Logging ──────────────────────────────────────────────────────────────────

logging.basicConfig(
    level=logging.DEBUG,                    # DEBUG so every step is visible in log file
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler(LOG_FILE)
    ]
)
log = logging.getLogger("cctv-agent")

def log_step(step, detail=""):
    """Log a clearly labelled step so failures are easy to trace."""
    msg = f"[STEP] {step}"
    if detail:
        msg += f" — {detail}"
    log.info(msg)

def log_ok(step, detail=""):
    msg = f"[OK]   {step}"
    if detail:
        msg += f" — {detail}"
    log.info(msg)

def log_fail(step, reason):
    log.error(f"[FAIL] {step} — {reason}")

def log_warn(step, reason):
    log.warning(f"[WARN] {step} — {reason}")

# ─── Config ───────────────────────────────────────────────────────────────────

def load_config():
    log_step("load_config", f"reading {CONFIG_FILE}")
    if not os.path.exists(CONFIG_FILE):
        log_fail("load_config", f"config.json not found at {CONFIG_FILE}")
        sys.exit(1)
    try:
        with open(CONFIG_FILE, "r") as f:
            config = json.load(f)
        log_ok("load_config", "config.json loaded successfully")
        return config
    except json.JSONDecodeError as e:
        log_fail("load_config", f"config.json is not valid JSON — {e}")
        sys.exit(1)
    except Exception as e:
        log_fail("load_config", f"unexpected error reading config — {e}")
        sys.exit(1)

def save_config(config):
    log_step("save_config", f"writing updated config to {CONFIG_FILE}")
    try:
        with open(CONFIG_FILE, "w") as f:
            json.dump(config, f, indent=2)
        log_ok("save_config", "config.json updated")
    except PermissionError:
        log_fail("save_config", f"no write permission on {CONFIG_FILE} — run as correct user")
        sys.exit(1)
    except Exception as e:
        log_fail("save_config", f"unexpected error — {e}")
        sys.exit(1)

# ─── HTTP helpers ─────────────────────────────────────────────────────────────

def http_post(url, payload, headers, timeout=10):
    body = json.dumps(payload)
    try:
        if USE_REQUESTS:
            resp = http_lib.post(url, data=body, headers=headers, timeout=timeout)
            try:
                return resp.status_code, resp.json()
            except Exception:
                return resp.status_code, {"raw": resp.text[:300]}
        else:
            req = urllib.request.Request(url, data=body.encode(), headers=headers, method="POST")
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.status, json.loads(r.read().decode())

    except ConnectionRefusedError:
        log_fail("http_post", f"connection refused — is the server reachable? url={url}")
        return 0, {"error": "connection_refused"}
    except socket.timeout:
        log_fail("http_post", f"request timed out after {timeout}s — url={url}")
        return 0, {"error": "timeout"}
    except OSError as e:
        log_fail("http_post", f"network error — {e} — url={url}")
        return 0, {"error": str(e)}
    except Exception as e:
        log_fail("http_post", f"unexpected error — {e} — url={url}")
        log.debug(traceback.format_exc())
        return 0, {"error": str(e)}

def http_get(url, headers, timeout=10):
    try:
        if USE_REQUESTS:
            resp = http_lib.get(url, headers=headers, timeout=timeout)
            try:
                return resp.status_code, resp.json()
            except Exception:
                return resp.status_code, {"raw": resp.text[:300]}
        else:
            req = urllib.request.Request(url, headers=headers)
            with urllib.request.urlopen(req, timeout=timeout) as r:
                return r.status, json.loads(r.read().decode())

    except ConnectionRefusedError:
        log_fail("http_get", f"connection refused — url={url}")
        return 0, {"error": "connection_refused"}
    except socket.timeout:
        log_fail("http_get", f"request timed out after {timeout}s — url={url}")
        return 0, {"error": "timeout"}
    except OSError as e:
        log_fail("http_get", f"network error — {e} — url={url}")
        return 0, {"error": str(e)}
    except Exception as e:
        log_fail("http_get", f"unexpected error — {e} — url={url}")
        log.debug(traceback.format_exc())
        return 0, {"error": str(e)}

# ─── Self-registration ────────────────────────────────────────────────────────

def register(config):
    log_step("register", "first run — no token found in config.json")

    server       = config.get("laravel_server", {})
    project_code = server.get("project_code")
    api_url      = server.get("api_url", "").rstrip("/")

    if not api_url:
        log_fail("register", "laravel_server.api_url is missing from config.json")
        sys.exit(1)

    if not project_code:
        log_fail("register", "laravel_server.project_code is missing from config.json — cannot register without it")
        sys.exit(1)

    url     = api_url + "/api/agent/register"
    headers = {"Content-Type": "application/json", "Accept": "application/json"}
    payload = {"project_code": project_code, "hostname": socket.gethostname()}

    log_step("register", f"sending registration request to {url} with project_code={project_code}")

    attempt = 0
    while True:
        attempt += 1
        log.debug(f"[register] attempt #{attempt}")

        status, data = http_post(url, payload, headers)

        if status == 200 and data.get("token"):
            token    = data["token"]
            agent_id = data["agent_id"]
            config["laravel_server"]["agent_token"] = token
            config["agent"] = {"id": agent_id}
            save_config(config)
            log_ok("register", f"registered successfully — agent_id={agent_id}")
            return config

        elif status == 403:
            log_fail("register", f"project_code '{project_code}' was rejected by the server — check it is correct and the project is active")
            sys.exit(1)

        elif status == 404:
            log_fail("register", f"register endpoint not found — is {url} correct? check your api_url in config.json")
            sys.exit(1)

        elif status == 409:
            log_warn("register", "agent already registered for this project — attempting token recovery")
            recover_url = api_url + "/api/agent/recover"
            log_step("recover", f"calling {recover_url}")
            s2, d2 = http_post(recover_url, payload, headers)

            if s2 == 200 and d2.get("token"):
                config["laravel_server"]["agent_token"] = d2["token"]
                config["agent"] = {"id": d2["agent_id"]}
                save_config(config)
                log_ok("recover", f"token recovered — agent_id={d2['agent_id']}")
                return config
            elif s2 == 403:
                log_fail("recover", "project_code rejected during recovery — cannot recover token")
                sys.exit(1)
            else:
                log_warn("recover", f"recovery failed (status={s2}, response={d2}) — retrying in 10s")

        elif status == 422:
            log_fail("register", f"validation error from server — {data} — check config.json fields")
            sys.exit(1)

        elif status == 500:
            log_warn("register", f"server returned 500 internal error — retrying in 10s (attempt #{attempt})")

        elif status == 0:
            log_warn("register", f"could not reach server — check internet/VPN connection — retrying in 10s (attempt #{attempt})")

        else:
            log_warn("register", f"unexpected response status={status} body={data} — retrying in 10s (attempt #{attempt})")

        time.sleep(10)

# ─── Camera fetching ──────────────────────────────────────────────────────────

def fetch_cameras(config):
    log_step("fetch_cameras", "requesting camera list from Laravel")

    server  = config["laravel_server"]
    api_url = server["api_url"].rstrip("/")
    token   = server.get("agent_token")
    url     = api_url + "/api/agent/cameras"
    headers = {"Accept": "application/json", "X-Agent-Token": token}

    if not token:
        log_fail("fetch_cameras", "no agent_token in config — re-registering")
        config = register(config)
        return fetch_cameras(config)

    attempt = 0
    while True:
        attempt += 1
        log.debug(f"[fetch_cameras] attempt #{attempt} — GET {url}")

        status, data = http_get(url, headers)

        if status == 200:
            cameras = data.get("cameras", [])
            if not cameras:
                log_warn("fetch_cameras", "server returned 0 cameras — no cameras assigned to this agent yet")
            else:
                log_ok("fetch_cameras", f"{len(cameras)} cameras loaded")
            return cameras

        elif status == 401:
            log_fail("fetch_cameras", "token rejected (401 Unauthorized) — token may be revoked or project deleted — re-registering")
            config["laravel_server"].pop("agent_token", None)
            save_config(config)
            config = register(config)
            # update headers with new token and retry
            token   = config["laravel_server"]["agent_token"]
            headers = {"Accept": "application/json", "X-Agent-Token": token}

        elif status == 403:
            log_fail("fetch_cameras", "access forbidden (403) — agent may be deactivated on the server")
            sys.exit(1)

        elif status == 404:
            log_fail("fetch_cameras", f"endpoint not found (404) — is {url} correct?")
            sys.exit(1)

        elif status == 500:
            log_warn("fetch_cameras", f"server error (500) — retrying in 10s (attempt #{attempt})")
            time.sleep(10)

        elif status == 0:
            log_warn("fetch_cameras", f"could not reach server — check connection — retrying in 10s (attempt #{attempt})")
            time.sleep(10)

        else:
            log_warn("fetch_cameras", f"unexpected response status={status} body={data} — retrying in 10s")
            time.sleep(10)

# ─── Camera checks ────────────────────────────────────────────────────────────

def check_rtsp_port(ip, port=554, timeout=3):
    start = time.time()
    try:
        sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        sock.settimeout(timeout)
        result = sock.connect_ex((ip, int(port)))
        sock.close()
        latency = int((time.time() - start) * 1000)
        if result == 0:
            return True, latency
        else:
            log.debug(f"[rtsp_port] {ip}:{port} closed — connect_ex returned {result}")
            return False, latency
    except socket.timeout:
        log.debug(f"[rtsp_port] {ip}:{port} timed out after {timeout}s")
        return False, 0
    except OSError as e:
        log.debug(f"[rtsp_port] {ip}:{port} OS error — {e}")
        return False, 0
    except Exception as e:
        log.debug(f"[rtsp_port] {ip}:{port} unexpected error — {e}")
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
            log.debug(f"[snapshot] trying {url}")
            if USE_REQUESTS:
                from requests.auth import HTTPDigestAuth
                auth = HTTPDigestAuth(username, password) if username else None
                r = http_lib.get(url, auth=auth, timeout=timeout, stream=True)
                ct = r.headers.get("Content-Type", "")
                if r.status_code == 200 and "image" in ct:
                    log.debug(f"[snapshot] success at {url} — content-type={ct}")
                    return True, int((time.time()-start)*1000)
                else:
                    log.debug(f"[snapshot] {url} returned status={r.status_code} content-type={ct}")
            else:
                import base64
                req = urllib.request.Request(url)
                if username:
                    creds = base64.b64encode(f"{username}:{password}".encode()).decode()
                    req.add_header("Authorization", f"Basic {creds}")
                with urllib.request.urlopen(req, timeout=timeout) as r:
                    ct = r.headers.get("Content-Type", "")
                    if r.status == 200 and "image" in ct:
                        return True, int((time.time()-start)*1000)
                    log.debug(f"[snapshot] {url} returned status={r.status} content-type={ct}")
        except socket.timeout:
            log.debug(f"[snapshot] {url} timed out")
        except ConnectionRefusedError:
            log.debug(f"[snapshot] {url} connection refused")
        except Exception as e:
            log.debug(f"[snapshot] {url} failed — {e}")
        continue

    log.debug(f"[snapshot] all snapshot URLs failed for {ip}:{port}")
    return False, int((time.time()-start)*1000)

def check_ping(ip, timeout=2):
    try:
        start  = time.time()
        param  = "-n" if sys.platform == "win32" else "-c"
        result = subprocess.run(
            ["ping", param, "1", "-W", str(timeout), ip],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
            timeout=timeout + 1
        )
        latency = int((time.time()-start)*1000)
        if result.returncode != 0:
            log.debug(f"[ping] {ip} did not respond (returncode={result.returncode})")
        return result.returncode == 0, latency
    except subprocess.TimeoutExpired:
        log.debug(f"[ping] {ip} subprocess timed out")
        return False, 0
    except FileNotFoundError:
        log_fail("check_ping", "'ping' command not found on this system")
        return False, 0
    except Exception as e:
        log.debug(f"[ping] {ip} unexpected error — {e}")
        return False, 0

def check_camera(camera):
    ip        = camera.get("ip")
    cam_id    = camera.get("id")
    name      = camera.get("name", ip)
    method    = camera.get("check_method", "rtsp_port")
    rtsp_port = camera.get("rtsp_port", 554)
    http_port = camera.get("http_port", 80)
    username  = camera.get("username")
    password  = camera.get("password")
    channel   = camera.get("channel", 1)

    if not ip:
        log_fail("check_camera", f"camera id={cam_id} name='{name}' has no IP address — skipping")
        return None

    log.debug(f"[check_camera] id={cam_id} name='{name}' ip={ip} method={method}")

    online, latency = False, 0

    if method == "rtsp_port":
        online, latency = check_rtsp_port(ip, rtsp_port)

    elif method == "snapshot":
        if not username:
            log_warn("check_camera", f"camera '{name}' uses snapshot method but has no username — trying unauthenticated")
        online, latency = check_http_snapshot(ip, http_port, channel, username, password)

    elif method == "ping":
        online, latency = check_ping(ip)

    elif method == "rtsp_then_snapshot":
        online, latency = check_rtsp_port(ip, rtsp_port)
        if online and username:
            online, latency = check_http_snapshot(ip, http_port, channel, username, password)

    else:
        log_fail("check_camera", f"camera '{name}' has unknown check_method='{method}' — defaulting to rtsp_port")
        online, latency = check_rtsp_port(ip, rtsp_port)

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
    log_step("send_report", f"sending {len(results)} camera results to Laravel")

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
        updated = data.get("updated", "?")
        log_ok("send_report", f"{updated} cameras updated on server")
    elif status == 401:
        log_fail("send_report", "token rejected (401) — report not saved — will re-register on next cycle")
    elif status == 422:
        log_fail("send_report", f"validation error (422) — server rejected payload — {data}")
    elif status == 500:
        log_warn("send_report", "server error (500) — report not saved this cycle")
    elif status == 0:
        log_warn("send_report", "could not reach server — report not saved this cycle — check connection")
    else:
        log_warn("send_report", f"unexpected status={status} — {data}")

def send_heartbeat(config):
    log.debug("[heartbeat] sending heartbeat")

    server  = config["laravel_server"]
    url     = server["api_url"].rstrip("/") + "/api/agent/heartbeat"
    token   = server["agent_token"]
    headers = {"Content-Type":"application/json","Accept":"application/json","X-Agent-Token":token}
    payload = {
        "agent_id": config["agent"]["id"],
        "version" : "1.2.0",
        "at"      : datetime.utcnow().strftime("%Y-%m-%d %H:%M:%S"),
    }

    status, data = http_post(url, payload, headers, timeout=5)

    if status == 200:
        log.debug("[heartbeat] OK")
    elif status == 401:
        log_warn("heartbeat", "token rejected (401) — agent may have been deactivated on server")
    elif status == 0:
        log_warn("heartbeat", "could not reach server for heartbeat — check connection")
    else:
        log_warn("heartbeat", f"unexpected status={status}")

# ─── Main ─────────────────────────────────────────────────────────────────────

def run():
    log.info("=" * 60)
    log.info("  CCTV Monitoring Agent starting up")
    log.info(f"  Log file: {LOG_FILE}")
    log.info(f"  Python: {sys.version.split()[0]}  |  requests lib: {USE_REQUESTS}")
    log.info("=" * 60)

    config = load_config()

    # Validate minimum required config fields
    log_step("validate_config", "checking required fields")
    api_url = config.get("laravel_server", {}).get("api_url")
    if not api_url:
        log_fail("validate_config", "laravel_server.api_url is missing from config.json")
        sys.exit(1)
    project_code = config.get("laravel_server", {}).get("project_code")
    has_token    = bool(config.get("laravel_server", {}).get("agent_token"))
    if not project_code and not has_token:
        log_fail("validate_config", "config.json must have either project_code (first run) or agent_token (already registered)")
        sys.exit(1)
    log_ok("validate_config", f"api_url={api_url}  registered={has_token}")

    # First run: register
    if not has_token:
        config = register(config)

    interval               = config.get("check_interval_seconds", 30)
    camera_refresh_seconds = config.get("camera_refresh_seconds", 300)
    agent_id               = config["agent"]["id"]

    log.info("=" * 60)
    log.info(f"  Agent ID : {agent_id}")
    log.info(f"  Server   : {config['laravel_server']['api_url']}")
    log.info(f"  Interval : {interval}s  |  Camera refresh: {camera_refresh_seconds}s")
    log.info("=" * 60)

    cameras             = fetch_cameras(config)
    last_heartbeat      = 0
    last_camera_refresh = time.time()
    cycle_count         = 0

    while True:
        cycle_start = time.time()
        cycle_count += 1

        # Refresh camera list periodically
        if time.time() - last_camera_refresh >= camera_refresh_seconds:
            log_step("camera_refresh", f"re-fetching camera list (every {camera_refresh_seconds}s)")
            fresh = fetch_cameras(config)
            if fresh is not None:
                cameras = fresh
            last_camera_refresh = time.time()

        if not cameras:
            log_warn("main_loop", "no cameras to check — waiting for camera refresh")
            time.sleep(interval)
            continue

        log.info(f"--- Cycle #{cycle_count} @ {datetime.now().strftime('%H:%M:%S')} ({len(cameras)} cameras) ---")

        results = []
        for camera in cameras:
            if not camera.get("enabled", True):
                log.debug(f"[skip] camera id={camera.get('id')} name='{camera.get('name')}' is disabled")
                continue
            result = check_camera(camera)
            if result:
                results.append(result)

        if results:
            online  = sum(1 for r in results if r["status"] == "online")
            offline = sum(1 for r in results if r["status"] == "offline")
            log.info(f"Summary: {online} online, {offline} offline out of {len(results)} checked")
            send_report(config, results)
        else:
            log_warn("main_loop", "no results to report this cycle — all cameras may be disabled or misconfigured")

        if time.time() - last_heartbeat >= 60:
            send_heartbeat(config)
            last_heartbeat = time.time()

        elapsed   = time.time() - cycle_start
        sleep_for = max(0, interval - elapsed)
        log.debug(f"[cycle] took {elapsed:.1f}s — sleeping {sleep_for:.1f}s until next cycle")
        time.sleep(sleep_for)

if __name__ == "__main__":
    try:
        run()
    except KeyboardInterrupt:
        log.info("Agent stopped by user (KeyboardInterrupt).")
        sys.exit(0)
    except SystemExit as e:
        sys.exit(e.code)
    except Exception as e:
        log.critical(f"Agent crashed with unhandled exception: {e}")
        log.critical(traceback.format_exc())
        sys.exit(1)