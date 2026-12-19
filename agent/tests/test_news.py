import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from docx import Document

from ambagent.config import Config
from ambagent.news import publish_docx


def build_article(path: Path) -> None:
    document = Document()
    document.add_heading("Что делать при похмелье", level=0)
    for _ in range(8):
        document.add_paragraph(
            "Похмелье — это интоксикация и обезвоживание. Врач поможет быстрее, "
            "чем домашние методы, особенно при давлении и тахикардии. " * 2
        )
    document.add_heading("Когда нужен врач", level=1)
    document.add_paragraph("Если давление выше 160/100 или появляется аритмия — вызывайте врача.")
    document.add_heading("Что помогает", level=2)
    document.add_paragraph("Вода, сон, легкоусвояемая еда и наблюдение специалиста.")
    document.save(str(path))


class NewsTests(unittest.TestCase):
    def test_dry_run_marks_planned(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "news.docx"
            build_article(path)

            result = publish_docx(path, Config(), client=None, dry_run=True)

            self.assertEqual(result.action, "planned")
            self.assertEqual(result.slug, "chto-delat-pri-pohmele")
            self.assertEqual(result.status, "draft")
            self.assertTrue(result.description)

    def test_missing_file(self):
        result = publish_docx("/tmp/does-not-exist.docx", Config(), client=None, dry_run=True)
        self.assertEqual(result.action, "error")

    def test_publish_flag_sets_status(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "news.docx"
            build_article(path)
            result = publish_docx(path, Config(), client=None, dry_run=True, publish=True)
            self.assertEqual(result.status, "publish")


if __name__ == "__main__":
    unittest.main()
