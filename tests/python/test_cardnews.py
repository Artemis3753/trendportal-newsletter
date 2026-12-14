"""카드뉴스 도우미(tools/cardnews/cardnews.py)의 회귀 테스트. 사이트 호출(wp)은 mock으로 바꾼다."""
import json
import sys
import tempfile
import unittest
import xml.etree.ElementTree as ET
from pathlib import Path
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "tools" / "cardnews"))

import cardnews  # noqa: E402


def link(url, text=None):
    return f'<a href="{url}" rel="nofollow">{text or url}</a>'


class LinkifyTest(unittest.TestCase):
    def test_bare_domain_gets_https_in_href_only(self):
        self.assertEqual(cardnews.linkify("brand.co.kr/event"), link("https://brand.co.kr/event", "brand.co.kr/event"))

    def test_keeps_punctuation_and_particle_outside(self):
        self.assertEqual(
            cardnews.linkify("trendportal.kr에서 보세요."),
            link("https://trendportal.kr", "trendportal.kr") + "에서 보세요.",
        )
        self.assertEqual(cardnews.linkify("https://ex.com/a."), link("https://ex.com/a") + ".")

    def test_ignores_email_and_library_names(self):
        for text in ("문의 a@b.com", "Node.js 로 만든"):
            with self.subTest(text=text):
                self.assertEqual(cardnews.linkify(text), text)

    def test_leaves_existing_anchor(self):
        anchor = '<a href="https://ex.com">ex.com</a>'
        self.assertEqual(cardnews.linkify(anchor), anchor)

    @unittest.expectedFailure
    def test_url_ending_with_its_own_parenthesis(self):
        # 알려진 버그: 끝의 ")"를 문장 부호로 보고 잘라서 링크가 "a_(1"에서 끊긴다. 고치면 이 표시를 뗀다
        self.assertEqual(cardnews.linkify("(https://ex.com/a_(1))."), "(" + link("https://ex.com/a_(1)") + ").")


def frame(name="", x=0, y=0, height=450):
    return ET.Element("frame", name=name, x=str(x), y=str(y), height=str(height))


class FrameOrderTest(unittest.TestCase):
    def test_reads_rows_top_down_then_left_right(self):
        # x만으로 정렬하면 두 줄 배치가 섞인다. 같은 줄은 y가 조금 어긋날 수 있다
        frames = [frame("b2", x=400, y=510), frame("a2", x=400, y=4), frame("b1", x=0, y=500), frame("a1", x=0, y=0)]
        self.assertEqual([f.get("name") for f in cardnews.reading_order(frames)], ["a1", "a2", "b1", "b2"])

    def test_frame_number(self):
        self.assertEqual(cardnews.frame_no(frame("트렌드포털 802-3"), 0), 3)
        self.assertEqual(cardnews.frame_no(frame("표지"), 4), 5)


def card(*texts):
    """글자 레이어 목록 → 카드 프레임. 각 항목은 (글자, 속성 dict)."""
    fr = ET.Element("frame")
    for name, attrs in texts:
        ET.SubElement(fr, "text", name=name, **{k: str(v) for k, v in attrs.items()})
    return fr


BODY = "본문은 이 카드에서 가장 긴 글자 레이어라서 본문으로 읽혀요. 두 문장쯤 됩니다."


class ParagraphsTest(unittest.TestCase):
    def test_blank_line_splits_single_newline_joins(self):
        el = ET.Element("text", lines="첫 줄\n이어지는 줄\n\n둘째 문단", name="무시됨")
        self.assertEqual(cardnews.paragraphs(el), ["첫 줄 이어지는 줄", "둘째 문단"])

    def test_falls_back_to_name(self):
        self.assertEqual(cardnews.paragraphs(ET.Element("text", name=" 한 문단 ")), ["한 문단"])


class ReadCardTest(unittest.TestCase):
    def test_title_is_largest_font_and_extras_are_split(self):
        fr = card(
            ("가짜 제목", {"font": 100, "y": 700, "height": 100}),
            (BODY, {"font": 40, "y": 820, "height": 200}),
            ("© 가짜일보", {"font": 20, "y": 1300, "height": 30}),
            ("-가짜상회-", {"font": 30, "y": 1050, "height": 40}),
            ("@fake.handle / 가짜 이름", {"font": 30, "y": 1100, "height": 40}),
        )
        data, title_lines, extra, top = cardnews.read_card(fr)
        self.assertEqual(data["title"], "가짜 제목")
        self.assertEqual(data["what"], [BODY])
        self.assertEqual(data["src"], "가짜일보")
        self.assertEqual(data["brand"], "가짜상회")
        self.assertEqual(data["who"], {"handle": "fake.handle", "name": "가짜 이름"})
        self.assertEqual((title_lines, extra, top), (1, [], 700.0))

    def test_scattered_big_text_keeps_bottom_block(self):
        # 그림 속 목록이 제목과 같은 크기일 때, 붙어 있는 맨 아래 덩어리만 제목이다
        big = {"font": 100, "height": 100}
        fr = card(
            ("01", {**big, "y": 100}),
            ("02", {**big, "y": 300}),
            ("제목 첫 줄", {**big, "y": 700}),
            ("제목 둘째 줄", {**big, "y": 810}),
            (BODY, {"font": 40, "y": 950, "height": 200}),
        )
        data, title_lines, extra, _ = cardnews.read_card(fr)
        self.assertEqual(data["title"], "제목 첫 줄 제목 둘째 줄")
        self.assertEqual(title_lines, 2)
        self.assertEqual(sorted(extra), ["01", "02"])

    def test_without_font_uses_line_height(self):
        fr = card(("큰 제목", {"y": 700, "height": 80}), (BODY, {"y": 800, "height": 200}), ("작은 글", {"y": 1100, "height": 30}))
        data, _, extra, _ = cardnews.read_card(fr)
        self.assertEqual(data["title"], "큰 제목")
        self.assertEqual(extra, ["작은 글"])

    def test_returns_none_without_body(self):
        self.assertIsNone(cardnews.read_card(card()))
        self.assertIsNone(cardnews.read_card(card(("© 가짜일보", {"y": 0, "height": 30}))))


class CleanLinkTest(unittest.TestCase):
    def test_strips_tracking_keeps_youtube_id(self):
        for url, expected in (
            ("https://x.com/a/status/1?s=46", "https://x.com/a/status/1"),
            (" https://youtu.be/abc?si=zz ", "https://youtu.be/abc"),
            ("https://www.youtube.com/watch?v=abc&t=10#x", "https://www.youtube.com/watch?v=abc"),
        ):
            with self.subTest(url=url):
                self.assertEqual(cardnews.clean_link(url), expected)


class GuardTest(unittest.TestCase):
    """사람이 편집기에서 고쳤거나 발행한 글을 덮어쓰지 않는지."""

    SENT = {"title": "가짜 제목", "content": "<p>가짜 본문</p>"}

    def run_guard(self, status="draft", title=SENT["title"], content=SENT["content"], files=True):
        live = {"status": status, "title": {"raw": title}, "content": {"raw": content}}
        with tempfile.TemporaryDirectory() as tmp, patch.object(cardnews, "wp", return_value=live) as wp:
            d = Path(tmp)
            if files:
                (d / "result.json").write_text(json.dumps({"post_id": 1}), encoding="utf-8")
                (d / "published.json").write_text(json.dumps(self.SENT), encoding="utf-8")
            cardnews.guard(d)
            return wp

    def test_stops_on_published_post(self):
        with self.assertRaisesRegex(SystemExit, "이미 발행된 글"):
            self.run_guard(status="publish")

    def test_stops_on_edited_content_or_title(self):
        for change in ({"content": "<p>사람이 고침</p>"}, {"title": "사람이 고친 제목"}):
            with self.subTest(change=change), self.assertRaisesRegex(SystemExit, "직접 고친 내용"):
                self.run_guard(**change)

    def test_passes_untouched_draft(self):
        self.run_guard().assert_called_once_with("posts/1?context=edit")

    def test_new_order_does_not_call_site(self):
        self.run_guard(files=False).assert_not_called()


class CssProblemsTest(unittest.TestCase):
    def test_accepts_scoped_css(self):
        css = (".tp-a p{color:red}"
               "@media (max-width:600px){.tp-a h2{font-size:18px}}"
               "@keyframes tp-a-blink{from{opacity:0}to{opacity:1}}"
               ".tp-a{background:url('https://trendportal.kr/a.png')}")
        self.assertEqual(cardnews.css_problems(css, "tp-a"), [])

    def test_rejects(self):
        for name, css in (
            ("selector outside the class", "footer{display:none}"),
            ("class with the same prefix", ".tp-a-other{color:red}"),
            ("one bad selector in a list", ".tp-a, body{color:red}"),
            ("inside media query", "@media (max-width:600px){body{color:red}}"),
            ("import", "@import url(x.css);"),
            ("font-face", "@font-face{font-family:x}"),
            ("unprefixed keyframes", "@keyframes blink{from{opacity:0}}"),
            ("external image", ".tp-a{background:url(https://example.invalid/a.png)}"),
            ("closing tag", ".tp-a::after{content:'</style>'}"),
            ("unclosed brace", ".tp-a{color:red"),
        ):
            with self.subTest(name):
                self.assertTrue(cardnews.css_problems(css, "tp-a"))


if __name__ == "__main__":
    unittest.main()
