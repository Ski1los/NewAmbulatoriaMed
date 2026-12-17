import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ambagent.health import Check, HealthReport, PageParser, _is_internal, _norm, format_report


SAMPLE_HTML = """
<!doctype html><html lang="ru"><head>
<title>Вывод из запоя в Омске — от 1 200 ₽</title>
<meta name="description" content="Капельница на дому и в клинике, врач за 30 минут.">
<link rel="canonical" href="https://example.com/vyvod/">
<link rel="stylesheet" href="/style.css">
<script src="/app.js"></script>
</head><body>
<h1>Вывод из запоя</h1><h2>Цены</h2>
<img src="/a.jpg" alt="Фото"><img src="/b.jpg" alt="">
<a href="/ceny/">Цены</a><a href="https://other.site/x">Внешняя</a>
</body></html>
"""


class HealthTests(unittest.TestCase):
    def test_parser_collects(self):
        parser = PageParser()
        parser.feed(SAMPLE_HTML)
        parser.close()

        self.assertIn("Вывод из запоя", parser.title)
        self.assertTrue(parser.meta["description"].startswith("Капельница"))
        self.assertEqual(len(parser.h1), 1)
        self.assertEqual(parser.h2, ["Цены"])
        self.assertEqual(parser.canonical, "https://example.com/vyvod/")
        self.assertEqual(len(parser.styles), 1)
        self.assertEqual(len(parser.scripts), 1)
        self.assertEqual(len(parser.images), 2)
        self.assertEqual(len(parser.links), 2)

    def test_is_internal(self):
        self.assertTrue(_is_internal("/ceny/", "example.com"))
        self.assertFalse(_is_internal("https://other.site/x", "example.com"))

    def test_norm(self):
        self.assertEqual(_norm("/ceny/", "https://example.com/"), "https://example.com/ceny")

    def test_report_ok(self):
        report = HealthReport(base_url="https://example.com/", started_at="now", duration_ms=100)
        report.checks = [Check("Доступность", "ok", "HTTP 200")]
        self.assertTrue(report.ok)
        self.assertIn("Все проверки пройдены", format_report(report))

    def test_report_failures(self):
        report = HealthReport(base_url="https://example.com/", started_at="now", duration_ms=100)
        report.checks = [Check("Доступность", "fail", "HTTP 500")]
        self.assertFalse(report.ok)
        self.assertIn("ЕСТЬ ПРОБЛЕМЫ", format_report(report))
        self.assertEqual(report.as_dict()["failures"], 1)


if __name__ == "__main__":
    unittest.main()
