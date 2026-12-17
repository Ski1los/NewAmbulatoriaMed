import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ambagent.blocks import Block, heading, image, list_block, paragraph, render, table


class BlocksTests(unittest.TestCase):
    def test_heading_levels_clamped(self):
        self.assertIn('"level":2', heading("Заголовок", 1))
        self.assertIn('"level":6', heading("Заголовок", 9))

    def test_paragraph_escapes_html(self):
        result = paragraph('<script>alert("x")</script>')
        self.assertNotIn("<script>", result)
        self.assertIn('alert("x")', result)

    def test_unknown_tags_and_attrs_removed(self):
        result = paragraph('Текст <span onclick="evil()">клик</span>')
        self.assertNotIn("span", result)
        self.assertNotIn("onclick", result)
        self.assertIn("клик", result)

    def test_paragraph_keeps_strong(self):
        result = paragraph("Текст <strong>важно</strong> дальше")
        self.assertIn("<strong>важно</strong>", result)

    def test_list_merging(self):
        result = render([
            Block(kind="list", items=["раз"]),
            Block(kind="list", items=["два"]),
        ])
        self.assertEqual(result.count("<!-- wp:list -->"), 1)
        self.assertIn("<li>раз</li>", result)
        self.assertIn("<li>два</li>", result)

    def test_ordered_list(self):
        self.assertIn("<ol", list_block(["a"], ordered=True))

    def test_table_render(self):
        result = table([["Услуга", "Цена"], ["Капельница", "1200"]])
        self.assertIn("<th>Услуга</th>", result)
        self.assertIn("<td>1200</td>", result)

    def test_image_block(self):
        result = image("https://example.com/a.jpg", "Фото", 12)
        self.assertIn('"id": 12', result)
        self.assertIn("wp-image-12", result)
        self.assertIn('alt="Фото"', result)

    def test_render_empty(self):
        self.assertEqual(render([]), "")


if __name__ == "__main__":
    unittest.main()
