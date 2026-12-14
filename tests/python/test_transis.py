"""일정 비서(transis/transis.py)의 회귀 테스트. 네트워크를 쓰지 않는다."""
import datetime as dt
import json
import os
import sys
import unittest
from pathlib import Path
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / "transis"))

import transis  # noqa: E402

TODAY = dt.date(2026, 10, 19)  # 월요일. 오늘 날짜에 따라 결과가 바뀌지 않게 고정한다


def item(days=None, **over):
    """가짜 일정 한 건. days는 TODAY에서 며칠 뒤인지, None이면 날짜 없음."""
    date = "" if days is None else (TODAY + dt.timedelta(days=days)).isoformat()
    return {"no": 1, "type": "upload", "brand": "", "title": "가짜 일정", "date": date, "time": "", "done": False, **over}


class IsDueTest(unittest.TestCase):
    def test_done_is_excluded(self):
        self.assertFalse(transis.is_due(item(0, done=True), TODAY))

    def test_undated_only_memo(self):
        self.assertTrue(transis.is_due(item(type="memo"), TODAY))
        self.assertFalse(transis.is_due(item(type="upload"), TODAY))

    def test_overdue_is_included(self):
        for kind in ("upload", "draft", "shoot", "pay", "memo"):
            with self.subTest(kind=kind):
                self.assertTrue(transis.is_due(item(-30, type=kind), TODAY))

    def test_lead_time_per_type(self):
        # 값을 모듈에서 읽지 않고 직접 적는다. 그래야 LEAD가 실수로 바뀌면 실패한다
        for kind, lead in (("upload", 1), ("draft", 3), ("shoot", 3), ("pay", 3), ("memo", 1)):
            with self.subTest(kind=kind):
                self.assertTrue(transis.is_due(item(lead, type=kind), TODAY))
                self.assertFalse(transis.is_due(item(lead + 1, type=kind), TODAY))


class SortKeyTest(unittest.TestCase):
    def test_order(self):
        items = [
            item(1, no=1, time="09:00"),
            item(0, no=2),
            item(0, no=3, time="15:00"),
            item(0, no=4, time="09:00"),
            item(no=5, type="memo"),
        ]
        self.assertEqual([x["no"] for x in sorted(items, key=transis.sort_key)], [5, 4, 3, 2, 1])


class RelDayTest(unittest.TestCase):
    def test_words_and_dates(self):
        for days, expected in ((-3, "3일 지남"), (0, "오늘"), (1, "내일"), (2, "모레"), (3, "10/22 (목)")):
            with self.subTest(days=days):
                self.assertEqual(transis.rel_day(item(days), TODAY), expected)

    def test_undated(self):
        self.assertEqual(transis.rel_day(item(type="memo"), TODAY), "언제든")
        self.assertEqual(transis.rel_day(item(type="draft"), TODAY), transis.TBD_DATE)


class TitleHtmlTest(unittest.TestCase):
    def test_brand_appears_once(self):
        out = transis.title_html(item(brand="가짜상회", title="가짜상회 릴스 업로드"))
        self.assertEqual(out.count("가짜상회"), 1)
        self.assertTrue(out.endswith(" 릴스 업로드"))

    def test_memo_has_no_brand(self):
        self.assertEqual(transis.title_html(item(type="memo", brand="메모", title="전화하기")), "전화하기")

    def test_escapes_html(self):
        out = transis.title_html(item(brand="<b>", title="<script>"))
        self.assertIn("&lt;b&gt;", out)
        self.assertIn("&lt;script&gt;", out)
        self.assertNotIn("<script>", out)


class DoneLinkTest(unittest.TestCase):
    # Code.gs의 sign_()이 같은 값을 내야 하므로 벡터를 파일로 빼 두고 양쪽 테스트가 함께 읽는다
    VECTOR = json.loads((ROOT / "tests" / "fixtures" / "done_link.json").read_text(encoding="utf-8"))

    def test_signed_link(self):
        v = self.VECTOR
        with patch.dict(os.environ, {"TRANSIS_URL": v["url"], "TRANSIS_TOKEN": v["token"]}):
            link = transis.done_link({"no": v["no"]})
        self.assertEqual(link, f"{v['url']}?a=done&no={v['no']}&sig={v['sig']}")
        self.assertNotIn(v["token"], link)

    def test_empty_without_env(self):
        with patch.dict(os.environ, {}, clear=True):
            self.assertEqual(transis.done_link({"no": 7}), "")


if __name__ == "__main__":
    unittest.main()
