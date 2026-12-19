import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from docx import Document

from ambagent.docx_reader import read_docx


def build_sample(path: Path) -> None:
    document = Document()

    document.add_heading("Как пережить первые дни после запоя", level=0)
    document.add_paragraph("Восстановление занимает несколько дней. Разберём по шагам.")

    document.add_heading("Первый день", level=1)
    paragraph = document.add_paragraph()
    run = paragraph.add_run("Важно пить воду")
    run.bold = True
    paragraph.add_run(" и не пропускать назначения врача.")

    document.add_paragraph("Сон", style="List Bullet")
    document.add_paragraph("Питание", style="List Bullet")

    document.add_heading("Когда звонить врачу", level=2)
    document.add_paragraph("При судорогах или спутанности сознания — немедленно.")

    table = document.add_table(rows=2, cols=2)
    table.cell(0, 0).text = "Симптом"
    table.cell(0, 1).text = "Действие"
    table.cell(1, 0).text = "Температура"
    table.cell(1, 1).text = "Вызвать врача"

    document.save(str(path))


class DocxTests(unittest.TestCase):
    def test_reads_structure(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "article.docx"
            build_sample(path)

            content = read_docx(path, images_dir=Path(tmp) / "img")

            self.assertEqual(content.title, "Как пережить первые дни после запоя")

            kinds = [block.kind for block in content.blocks]
            self.assertIn("heading", kinds)
            self.assertIn("list", kinds)
            self.assertIn("table", kinds)

            headings = content.headings
            self.assertEqual(headings[0], (2, "Первый день"))
            self.assertEqual(headings[1], (3, "Когда звонить врачу"))

            bold_block = next(b for b in content.blocks if b.kind == "paragraph" and "Важно" in b.text)
            self.assertIn("<strong>Важно пить воду</strong>", bold_block.text)

            list_block = next(b for b in content.blocks if b.kind == "list")
            self.assertEqual(len(list_block.items), 2)

            table_block = next(b for b in content.blocks if b.kind == "table")
            self.assertEqual(table_block.rows[1][1], "Вызвать врача")

    def test_title_fallback(self):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "fallback.docx"
            document = Document()
            document.add_paragraph("Просто текст без заголовка")
            document.save(str(path))

            content = read_docx(path, images_dir=Path(tmp) / "img")
            self.assertIn("Просто текст", content.title)


if __name__ == "__main__":
    unittest.main()
