from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
import json


MAX_PAYLOAD_BYTES = 65536


class AlertReceiver(BaseHTTPRequestHandler):
    def do_POST(self) -> None:
        if self.path != "/alerts":
            self.send_error(404)
            return

        try:
            content_length = int(self.headers.get("Content-Length", "0"))
        except ValueError:
            self.send_error(400)
            return

        if content_length <= 0 or content_length > MAX_PAYLOAD_BYTES:
            self.send_error(413)
            return

        try:
            payload = json.loads(self.rfile.read(content_length))
        except (json.JSONDecodeError, UnicodeDecodeError):
            self.send_error(400)
            return

        alerts = payload.get("alerts", [])
        summary = {
            "status": payload.get("status", "unknown"),
            "alerts": [
                {
                    "name": alert.get("labels", {}).get("alertname", "unknown"),
                    "severity": alert.get("labels", {}).get("severity", "unknown"),
                }
                for alert in alerts
                if isinstance(alert, dict)
            ],
        }
        print(json.dumps(summary, separators=(",", ":")), flush=True)
        self.send_response(204)
        self.end_headers()

    def log_message(self, format_string: str, *args: object) -> None:
        return


if __name__ == "__main__":
    ThreadingHTTPServer(("0.0.0.0", 8080), AlertReceiver).serve_forever()
