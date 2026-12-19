#!/usr/bin/env python3
"""Отдаёт файлы сборки на скачивание прямо в браузере.

Каждый файл отдаётся с Content-Disposition: attachment, поэтому Chrome
скачивает его, а не пытается открыть. Страница / — список файлов.
"""
import http.server
import os
import socketserver
import urllib.parse

PORT = int(os.environ.get("PORT", "9600"))
ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "release", "site")

FILES = [
    ("ambulatoria-stand-package.zip", "Всё одним архивом: тема, wp-config, .htaccess, инструкция", "5,8 МБ"),
    ("wp-content.zip", "Только тема и служебные плагины — заливать в stand/ и распаковывать там", "5,8 МБ"),
    ("wp-config.php", "Конфиг WordPress: вписать 4 строки базы и соли", "3,4 КБ"),
    ("htaccess-noindex.txt", "Блок для .htaccess: запрет индексации для картинок, CSS и PDF", "0,9 КБ"),
    ("ПРОЧТИ-МЕНЯ.txt", "Три правила, на которых чаще всего спотыкаются", "3,7 КБ"),
    ("ХОСТИНГ-ШАГ-ЗА-ШАГОМ.md", "Полная пошаговая инструкция", "25 КБ"),
]

PAGE = """<!doctype html>
<html lang="ru"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive,nosnippet,noimageindex">
<title>Сборка сайта «Амбулатория здоровья» — скачать</title>
<style>
:root {{ color-scheme: light; }}
* {{ box-sizing: border-box; }}
body {{ margin:0; padding:24px 16px 48px; font:16px/1.55 -apple-system,"Segoe UI",Roboto,Arial,sans-serif;
       color:#1c2b33; background:#f4f7f8; }}
.wrap {{ max-width:720px; margin:0 auto; }}
h1 {{ font-size:22px; line-height:1.3; margin:0 0 6px; }}
p.lead {{ margin:0 0 22px; color:#5a6b75; font-size:15px; }}
a.item {{ display:flex; align-items:center; gap:14px; padding:14px 16px; margin-bottom:10px;
          background:#fff; border:1px solid #dde6ea; border-radius:12px; text-decoration:none; color:inherit; }}
a.item:hover {{ border-color:#0f7a6c; box-shadow:0 2px 10px rgba(15,122,108,.10); }}
a.item:active {{ transform:scale(.995); }}
.ico {{ flex:0 0 40px; width:40px; height:40px; border-radius:10px; background:#e6f4f1; color:#0f7a6c;
        display:flex; align-items:center; justify-content:center; font-size:18px; font-weight:700; }}
.t {{ flex:1 1 auto; min-width:0; }}
.t b {{ display:block; font-size:15px; font-weight:600; overflow-wrap:anywhere; }}
.t span {{ display:block; font-size:13px; color:#6b7c86; margin-top:2px; }}
.size {{ flex:0 0 auto; font-size:13px; color:#0f7a6c; font-weight:600; white-space:nowrap; }}
.dl {{ font-size:13px; color:#8a9aa3; margin-left:4px; }}
.note {{ margin-top:22px; padding:14px 16px; background:#fff8e6; border:1px solid #f0dfae; border-radius:12px;
         font-size:14px; }}
.note b {{ display:block; margin-bottom:6px; }}
code {{ background:#eef3f5; padding:1px 5px; border-radius:4px; font-size:13px; }}
</style></head><body><div class="wrap">
<h1>Сборка сайта «Амбулатория здоровья»</h1>
<p class="lead">Нажмите на файл — Chrome сразу скачает его в папку «Загрузки».
Ничего открывать и распаковывать на этой странице не нужно.</p>
{items}
<div class="note">
<b>Три правила, чтобы не переделывать</b>
1. <code>wp-content.zip</code> распаковывать в каталог <code>stand/</code> (где <code>wp-admin</code>),
а не в <code>stand/wp-content/</code> — внутри архива уже есть папка <code>wp-content</code>.<br>
2. <code>wp-config.php</code> и <code>.htaccess</code> сохранять в UTF-8 без BOM.<br>
3. В FileZilla: двоичный режим передачи, «Перезаписать» при совпадении, «Показывать скрытые файлы».
</div>
<p class="lead" style="margin-top:20px">Скачайте первый файл — этого достаточно. Остальные нужны,
только если захотите залить что-то отдельно.</p>
</div></body></html>
"""


class Handler(http.server.SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=ROOT, **kwargs)

    def do_GET(self):
        path = urllib.parse.unquote(urllib.parse.urlparse(self.path).path)
        if path in ("/", "/index.html"):
            items = "\n".join(
                f'<a class="item" href="/{urllib.parse.quote(name)}" download>'
                f'<div class="ico">↓</div>'
                f'<div class="t"><b>{name}</b><span>{desc}</span></div>'
                f'<div class="size">{size}</div></a>'
                for name, desc, size in FILES
            )
            body = PAGE.format(items=items).encode("utf-8")
            self.send_response(200)
            self.send_header("Content-Type", "text/html; charset=utf-8")
            self.send_header("Content-Length", str(len(body)))
            self.send_header("X-Robots-Tag", "noindex, nofollow, noarchive")
            self.end_headers()
            self.wfile.write(body)
            return
        super().do_GET()

    def end_headers(self):
        path = urllib.parse.unquote(urllib.parse.urlparse(self.path).path)
        if path not in ("/", "/index.html"):
            name = os.path.basename(path)
            self.send_header("Content-Disposition", f'attachment; filename="{name}"')
            self.send_header("X-Robots-Tag", "noindex, nofollow, noarchive")
            self.send_header("Cache-Control", "no-store")
        self.send_header("Access-Control-Allow-Origin", "*")
        super().end_headers()

    def log_message(self, fmt, *args):
        print("%s - %s" % (self.address_string(), fmt % args), flush=True)


class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True


if __name__ == "__main__":
    with Server(("0.0.0.0", PORT), Handler) as httpd:
        print(f"Раздача файлов: http://0.0.0.0:{PORT}/ (каталог {ROOT})", flush=True)
        httpd.serve_forever()
