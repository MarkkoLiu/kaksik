import base64
import hmac
import os
import sqlite3
from datetime import datetime, timezone
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parent
DATA_DIR = Path(os.environ.get("DATA_DIR", "/data"))
STATS_TOKEN = os.environ.get("STATS_TOKEN", "")


def record(user_agent):
    DATA_DIR.mkdir(parents=True, exist_ok=True)
    day = datetime.now(timezone.utc).date().isoformat()
    ua = user_agent.lower()
    kind = "agent" if any(x in ua for x in ("claude", "anthropic", "openai", "chatgpt", "gpt", "perplexity", "gemini", "copilot", "cursor", "curl", "wget", "python", "node", "httpx")) else "other"
    with sqlite3.connect(DATA_DIR / "counts.sqlite", timeout=5) as db:
        db.execute("CREATE TABLE IF NOT EXISTS counts (day TEXT NOT NULL, kind TEXT NOT NULL, count INTEGER NOT NULL, PRIMARY KEY(day,kind))")
        db.execute("INSERT INTO counts VALUES (?, ?, 1) ON CONFLICT(day,kind) DO UPDATE SET count=count+1", (day, kind))


class Handler(BaseHTTPRequestHandler):
    def handle_request(self, head=False):
        path = urlsplit(self.path).path
        if path == "/health":
            return self.respond(200, b"ok\n", "text/plain", head)
        if path == "/agent.md":
            try:
                record(self.headers.get("User-Agent", ""))
            except (OSError, sqlite3.Error) as exc:
                print(f"Counter unavailable: {exc}", flush=True)
            return self.respond(200, (ROOT / "agent.md").read_bytes(), "text/markdown; charset=utf-8", head)
        if path in ("/stats", "/stats.php"):
            auth = self.headers.get("Authorization", "")
            expected = "Basic " + base64.b64encode(("kaksik:" + STATS_TOKEN).encode()).decode()
            if not STATS_TOKEN or not hmac.compare_digest(auth, expected):
                self.send_response(401)
                self.send_header("WWW-Authenticate", 'Basic realm="Kaksik statistics"')
                self.send_header("Content-Length", "0")
                self.end_headers()
                return
            try:
                with sqlite3.connect(DATA_DIR / "counts.sqlite") as db:
                    rows = db.execute("SELECT day, kind, count FROM counts ORDER BY day DESC, kind").fetchall()
            except sqlite3.Error:
                rows = []
            lines = ["day\tkind\trequests"] + [f"{d}\t{k}\t{n}" for d, k, n in rows]
            return self.respond(200, ("\n".join(lines) + "\n").encode(), "text/plain; charset=utf-8", head)
        return self.respond(404, b"Not found\n", "text/plain", head)

    def respond(self, status, body, content_type, head):
        self.send_response(status)
        self.send_header("Content-Type", content_type)
        self.send_header("Content-Length", str(len(body)))
        self.send_header("Cache-Control", "no-store")
        self.end_headers()
        if not head:
            self.wfile.write(body)

    def do_GET(self):
        self.handle_request()

    def do_HEAD(self):
        self.handle_request(True)


if __name__ == "__main__":
    ThreadingHTTPServer(("0.0.0.0", int(os.environ.get("PORT", "8080"))), Handler).serve_forever()
