import axios from "axios";

window.axios = axios;

// Laravel backend ke sath request secure banane ke liye
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";