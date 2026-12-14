"""트렌드 피드(tools/radar/radar.py)와 CSS 대조(tools/cardnews/css-sync.py)의 회귀 테스트."""
import importlib.util
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "tools" / "radar"))
sys.path.insert(0, str(ROOT / "tools" / "cardnews"))

import radar  # noqa: E402

# 파일 이름에 "-"가 있어서 import 문으로는 못 가져온다
_spec = importlib.util.spec_from_file_location("css_sync", ROOT / "tools" / "cardnews" / "css-sync.py")
css_sync = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(css_sync)


class RadarHelpersTest(unittest.TestCase):
    def test_plain(self):
        self.assertEqual(radar.plain("<p>A &amp; B</p>\n  <b>C</b>"), "A & B C")
        self.assertEqual(radar.plain(None), "")

    def test_is_english_means_no_hangul(self):
        # 이름과 달리 "한글이 없으면"이라 일본어 제목도 True다. 현재 동작을 그대로 고정한다
        self.assertTrue(radar.is_english({"orig": "New campaign"}))
        self.assertTrue(radar.is_english({"orig": "新しいキャンペーン"}))
        self.assertFalse(radar.is_english({"orig": "Nike 새 캠페인"}))

    def test_size_key_groups_resized_images(self):
        base = "https://example.invalid/photo.jpg"
        for url in (base, "https://example.invalid/photo-776x550.jpg", base + "?w=300"):
            with self.subTest(url=url):
                self.assertEqual(radar.size_key(url), base)


def block(order_id, body=".tp-a{color:red}"):
    return f"/* cardnews order {order_id} start */\n{body}\n/* cardnews order {order_id} end */"


class CssSyncTest(unittest.TestCase):
    REPO = "body{margin:0}\n" + block("319")

    def test_blocks_by_order_id(self):
        self.assertEqual(css_sync.blocks(self.REPO), {"319": block("319")})

    def test_mismatched_marks_are_not_a_block(self):
        self.assertEqual(css_sync.blocks("/* cardnews order 1 start */x/* cardnews order 2 end */"), {})

    def test_same_css_ignores_whitespace_and_blocks(self):
        live = "body { margin:0 }  " + block("319", ".tp-a{color:blue}")
        self.assertIsNone(css_sync.stray_diff(self.REPO, live))

    def test_ignores_wordpress_tail(self):
        self.assertIsNone(css_sync.stray_diff(self.REPO, self.REPO + ":root:where(.wp-block-categories){a:b}"))

    def test_detects_hand_edits(self):
        for name, live in (
            ("appended at the end", self.REPO + ".hand{color:red}"),
            ("changed outside blocks", self.REPO.replace("margin:0", "margin:8px")),
        ):
            with self.subTest(name):
                self.assertIsNotNone(css_sync.stray_diff(self.REPO, live))


if __name__ == "__main__":
    unittest.main()
