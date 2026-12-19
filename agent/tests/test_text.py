import sys
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from ambagent.text import reading_time, slugify, strip_tags, translit, truncate


class TextTests(unittest.TestCase):
    def test_translit(self):
        self.assertEqual(translit("Вывод из запоя"), "vyvod iz zapoya")
        self.assertEqual(translit("Щука"), "schuka")

    def test_slugify(self):
        self.assertEqual(slugify("Вывод из запоя в Омске!"), "vyvod-iz-zapoya-v-omske")
        self.assertEqual(slugify("  ---  "), "material")

    def test_slugify_limits_length(self):
        slug = slugify("очень длинное название " * 10, max_length=40)
        self.assertLessEqual(len(slug), 40)

    def test_truncate_keeps_words(self):
        text = "Слово " * 60
        result = truncate(text, 50)
        self.assertLessEqual(len(result), 51)
        self.assertTrue(result.endswith("…"))

    def test_strip_tags(self):
        self.assertEqual(strip_tags("<p>Привет <b>мир</b></p>"), "Привет мир")

    def test_reading_time(self):
        self.assertGreaterEqual(reading_time("слово " * 1000), 5)
        self.assertEqual(reading_time("коротко"), 1)


if __name__ == "__main__":
    unittest.main()
