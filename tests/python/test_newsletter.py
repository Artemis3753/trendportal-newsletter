"""뉴스레터 빌더(tools/newsletter/newsletter.py)의 회귀 테스트. 네트워크를 쓰지 않는다."""
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "tools" / "newsletter"))
sys.path.insert(0, str(ROOT / "tools" / "cardnews"))

import newsletter  # noqa: E402


class ResearchTalkTest(unittest.TestCase):
    """조사 과정이 독자에게 새는 문장을 잡는 검사. 놓치면 구독자 전원에게 발송된다."""

    def test_flags_research_talk(self):
        for sentence in (
            "이번 주 수집한 자료에서는 매출을 확인하지 못했다",
            "카드에 따르면 A가 B를 냈다",
            "카드가 소개한 혜택",
        ):
            with self.subTest(sentence=sentence):
                self.assertTrue(newsletter.research_talk(f"<p>{sentence}</p>"))

    def test_passes_normal_sentences(self):
        # 진짜 출처("현대카드")와 세상 소식을 말하는 문장은 걸리면 안 된다. 걸리면 발행이 막힌다
        for sentence in (
            "현대카드에 따르면 결제가 늘었다",
            "삼성카드가 소개한 혜택",
            "적지 않은 브랜드가 참여했다",
            "아직 확인되지 않았다",
        ):
            with self.subTest(sentence=sentence):
                self.assertEqual(newsletter.research_talk(f"<p>{sentence}</p>"), [])

    def test_finds_text_split_by_tags_and_entities(self):
        self.assertTrue(newsletter.research_talk("<p>카드에&#32;<b>따르면</b></p>"))
        self.assertTrue(newsletter.research_talk("<p><b>수집한</b> 자료</p>"))

    def test_ignores_head(self):
        self.assertEqual(newsletter.research_talk("<head><title>카드에 따르면</title></head><p>본문</p>"), [])


class WithFontTest(unittest.TestCase):
    STYLE = "font-family:" + newsletter.FONT + ";"

    def test_adds_style_when_missing(self):
        self.assertEqual(newsletter.with_font("<p>글</p>"), f'<p style="{self.STYLE}">글</p>')

    def test_prepends_to_existing_style(self):
        self.assertEqual(
            newsletter.with_font('<td style="color:red;">글</td>'),
            f'<td style="{self.STYLE}color:red;">글</td>',
        )

    def test_keeps_tag_that_already_has_font(self):
        doc = '<span style="font-family:serif;">글</span>'
        self.assertEqual(newsletter.with_font(doc), doc)

    def test_leaves_non_text_tags(self):
        # <br>은 <b>와, <link>는 <li>와 앞 글자가 같아서 잘못 걸리기 쉽다
        doc = '<div><br><img src="a.png"><link rel="x"></div>'
        self.assertEqual(newsletter.with_font(doc), doc)


class MailFooterTest(unittest.TestCase):
    def build(self, nl=None, sender=()):
        order = {"issue": "26.10 3주차"}
        letter = {"letter": ["안녕하세요"], "cards": [], **(nl or {})}
        return newsletter.mail_html(order, {"cards": []}, letter, {}, None, sender)

    def test_default_footer(self):
        mail = self.build()
        self.assertIn("© 2026 트렌드포털", mail)
        self.assertIn("mailto:contact@trendportal.kr", mail)

    def test_ad_footer_escapes_sender_lines(self):
        mail = self.build({"ad": True}, sender=["가짜 <발신자>", "010-0000-0000"])
        self.assertIn("가짜 &lt;발신자&gt;<br>010-0000-0000", mail)
        self.assertNotIn("© 2026", mail)

    def test_ad_without_sender_shows_warning(self):
        # 광고 호가 발신자 정보 없이 조용히 나가면 안 된다
        self.assertIn("광고 호인데 발신자 정보 없음", self.build({"ad": True}))

    def test_every_footer_has_unsubscribe(self):
        for nl, sender in ((None, ()), ({"ad": True}, ["가짜 발신자"]), ({"ad": True}, ())):
            with self.subTest(nl=nl, sender=sender):
                self.assertIn('<a href="$%unsubscribe%$"', self.build(nl, sender))


class MailNoticeTest(unittest.TestCase):
    def test_string_notice_is_one_paragraph(self):
        # 문자열을 목록처럼 돌면 글자마다 <p>가 생겨 세로로 쌓였다
        nl = {"letter": [], "cards": [], "notice": {"title": "공지 제목", "text": "이벤트를 열어요"}}
        mail = newsletter.mail_html({"issue": "26.10 3주차"}, {"cards": []}, nl, {}, None)
        self.assertIn(">이벤트를 열어요</p>", mail)
        self.assertNotIn(">이</p>", mail)


if __name__ == "__main__":
    unittest.main()
