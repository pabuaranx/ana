import html
import os
import re
import sys
import urllib.error
import urllib.request
from pathlib import Path

SOURCE_URL = os.getenv(
    "SOURCE_URL",
    "https://tvplay.my.id/tvku/tvlokal/index.php?key=44ZKZU",
)
USER_AGENT = os.getenv("USER_AGENT", "okhttp/4.11.0")
KEYWORDS = [
    k.strip()
    for k in os.getenv("TARGET_KEYWORDS", "LIGA EROPA").split(",")
    if k.strip()
]
OUTPUT_DIR = Path(os.getenv("OUTPUT_DIR", "output"))


def fetch_source(url: str, ua: str) -> tuple[int, str]:
    headers = {
        "User-Agent": ua,
        "Accept": "*/*",
        "Accept-Language": "en-US,en;q=0.9,id-ID;q=0.8,id;q=0.7",
        "Connection": "keep-alive",
    }
    req = urllib.request.Request(url, headers=headers, method="GET")
    with urllib.request.urlopen(req, timeout=30) as resp:
        status = int(resp.getcode() or 0)
        raw_bytes = resp.read()
        charset = resp.headers.get_content_charset() or "utf-8"
        try:
            text = raw_bytes.decode(charset, errors="replace")
        except LookupError:
            text = raw_bytes.decode("utf-8", errors="replace")
        return status, text


def matches_keywords(text: str, keywords: list[str]) -> bool:
    low = text.lower()
    return any(kw.lower() in low for kw in keywords)


def filter_playlist(content: str, keywords: list[str], ua: str) -> tuple[str, str]:
    """
    Mengembalikan tuple (filename, file_content).
    Jika format DASH MPD, mengembalikan TEST.mpd.
    Jika format M3U, mengembalikan TEST.m3u yang sudah difilter.
    """
    if "<MPD" in content.upper():
        return "TEST.mpd", content

    clean_content = html.unescape(content)
    lines = re.split(r"\r\n|\r|\n", clean_content)

    output: list[str] = ["#EXTM3U"]
    capture = False
    channel_buffer: list[str] = []

    for line in lines:
        line_trim = line.strip()
        if not line_trim or line_trim.upper() == "#EXTM3U":
            continue

        # 1. Awal metadata channel (#EXTINF)
        if line_trim.upper().startswith("#EXTINF"):
            capture = matches_keywords(line_trim, keywords)
            channel_buffer = [line_trim] if capture else []
            continue

        # 2. Tag/properti tambahan (#KODIPROP, #EXTVLCOPT, #EXTGRP, dll.)
        if line_trim.startswith("#"):
            if not capture and matches_keywords(line_trim, keywords) and channel_buffer:
                capture = True

            if capture:
                if "http-user-agent=" in line_trim.lower():
                    line_trim = re.sub(
                        r"http-user-agent=.*",
                        f"http-user-agent={ua}",
                        line_trim,
                        flags=re.IGNORECASE,
                    )
                channel_buffer.append(line_trim)
            continue

        # 3. URL stream sebagai penutup blok channel
        if capture and re.match(
            r"^(https?|rtmp|rtsp|rtp|udp|mms)://",
            line_trim,
            flags=re.IGNORECASE,
        ):
            channel_buffer.append(line_trim)
            output.extend(channel_buffer)
            capture = False
            channel_buffer = []

    if len(output) == 1:
        output.append("#EXTINF:-1,Tidak ada channel cocok untuk keyword target")
        output.append("http://127.0.0.1/empty.ts")

    return "TEST", "\n".join(output) + "\n"


def write_file_atomic(target_path: Path, data: str) -> None:
    target_path.parent.mkdir(parents=True, exist_ok=True)
    tmp_path = target_path.with_name(f".{target_path.name}.tmp.{os.getpid()}")
    tmp_path.write_text(data, encoding="utf-8")
    os.replace(tmp_path, target_path)


def main() -> int:
    try:
        status_code, content = fetch_source(SOURCE_URL, USER_AGENT)
    except urllib.error.HTTPError as exc:
        print(f"HTTP Error {exc.code}: {exc.reason}", file=sys.stderr)
        return 1
    except urllib.error.URLError as exc:
        print(f"Koneksi gagal: {exc.reason}", file=sys.stderr)
        return 1
    except Exception as exc:
        print(f"Error saat mengambil playlist: {exc}", file=sys.stderr)
        return 1

    if status_code < 200 or status_code >= 300 or not content.strip():
        print(f"Respons tidak valid (HTTP {status_code})", file=sys.stderr)
        return 1

    upper_content = content.upper()
    if "AKSES DITOLAK" in upper_content or "403 FORBIDDEN" in upper_content:
        print("Akses ditolak oleh server sumber (cek UA / Key / IP runner).", file=sys.stderr)
        return 1

    filename, filtered_data = filter_playlist(content, KEYWORDS, USER_AGENT)
    out_file = OUTPUT_DIR / filename
    write_file_atomic(out_file, filtered_data)
    print(f"Berhasil menyimpan {out_file} ({len(filtered_data)} bytes)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
