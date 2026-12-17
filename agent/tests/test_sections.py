import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ambagent.sections import SectionError, build_page, template_path, validate

MINIMAL = {
    "slug": "test-page",
    "title": "Тестовая страница",
    "description": "Описание",
    "template": "service",
    "sections": [
        {"type": "hero", "h1": "Заголовок", "bullets": ["раз", "два"]},
        {"type": "faq", "items": [{"q": "Вопрос?", "a": "Ответ."}]},
        {"type": "cta", "title": "Позвоните", "text": "Круглосуточно"},
    ],
}


class SectionsTests(unittest.TestCase):
    def test_validate_ok(self):
        self.assertEqual(validate(MINIMAL), [])

    def test_validate_reports_missing(self):
        problems = validate({"slug": "x", "sections": []})
        joined = " ".join(problems)
        self.assertIn("title", joined)
        self.assertIn("секций", joined)

    def test_unknown_section(self):
        spec = {**MINIMAL, "sections": MINIMAL["sections"] + [{"type": "nope"}]}
        self.assertIn("неизвестный тип", " ".join(validate(spec)))

    def test_build_contains_markup(self):
        html = build_page(MINIMAL)
        self.assertIn('class="hero"', html)
        self.assertIn("faq__item", html)
        self.assertIn("[amb_cta", html)
        self.assertIn("<!-- wp:html -->", html)
        self.assertEqual(html.count("<!-- wp:html -->"), html.count("<!-- /wp:html -->"))

    def test_build_escapes_user_text(self):
        spec = {**MINIMAL, "sections": [{"type": "hero", "h1": "<script>x</script>", "bullets": []}]}
        html = build_page(spec)
        self.assertNotIn("<script>", html)

    def test_invalid_raises(self):
        with self.assertRaises(SectionError):
            build_page({"slug": "x", "title": "t", "sections": []})

    def test_template_path(self):
        self.assertEqual(template_path({"template": "service"}), "templates/service.php")
        self.assertEqual(template_path({"template": "landing"}), "templates/landing.php")
        self.assertEqual(template_path({}), "templates/service.php")


if __name__ == "__main__":
    unittest.main()
