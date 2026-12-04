# Newsletter

Shared rules for the weekly newsletter (Stibee), for people and for Claude. Anything decided about the newsletter in a conversation goes into this file the same day; a decision that lives only in notes or a chat does not reach whoever writes the next issue.

The site's ultimate goal is an active reader-report board. The newsletter serves it: every issue invites reports, and from 10/30 it features the reports chosen that week.

## Weekly flow

| when | what |
| :- | :- |
| by Thursday | The weekly roundup card news for Instagram is finished. The team sends the Figma zip (and the Instagram caption). |
| Thursday | Claude researches and writes the issue (`issue.json`), builds it, and sends a preview for review. The site's weekly roundup post is made from the same zip (`docs/post-formats.md`). |
| Thursday, after review | The HTML goes into Stibee's HTML editor and is scheduled. |
| Friday 08:30 | The card news goes up on Instagram and the newsletter goes out. |

The first issue (26.10 4주차, 10/23) is made in Claude Code. From the second issue (10/30) the same work moves to the helper tab and the cloud chef.

## Who writes

Claude writes the whole issue: letter, editor picks, every card, notices, closing. The team reviews before it is scheduled. (This replaced the 10/6 plan where the team wrote it themselves.)

## 💡 주목 포인트 in the newsletter

- **Go beyond the card.** For each card, research the background, numbers, similar cases and why it is happening now, and write the insight from that. The card is the starting point, not the limit. Never restate the card's or the caption's own sentences in other words: the 💡 starts where they stop. For a video card the helper cannot watch the video, so it works from the caption, the card text, the still and the pages it opens.
- **Length is fine.** Three to five paragraphs per card is expected; spending more searches, page reads and tokens for quality is approved (site owner, 10/25: the Stibee issue must be rich and must not contain a falsehood).
- **Facts need sources.** Write only what a source supports, and list the sources for each card (`sources`, shown as 참고 links under the box). If something cannot be confirmed, leave it out or flag it for review; do not guess.
- **Read the page, not the snippet.** A number, date, name, price or quote goes in only if it was read on a page that was opened (`WebFetch`); a search snippet alone is not enough. A reason a brand did something is written as fact only if a source says it; otherwise it is worded as a reading or left out.
- **Never name the card as a source (12/5, strict).** The card's facts are our own reporting and the reader has just seen the card above the 💡, so they are stated plainly: "라네즈가 밀크탕 시딩 키트를 공개했다", never "카드에 따르면 라네즈는 …". No "카드에 따르면", "카드에서는", "카드가 꼽은", "캡션에 따르면", "게시물에 따르면" anywhere in the mail. The 💡 does not open by restating the card either; its first sentence already goes beyond it. Why: the rule used to say "what the card says is attributed to the card", and the chef read it literally. Every issue it wrote, from 26.10 5주차 to 26.11 4주차, carried 3 to 10 such phrases (up to one per card), and readers found the mail stiff and AI-sounding. The first issue, written in Claude Code, had none.
- **Never tell the reader what could not be found (10/30, strict).** What cannot be confirmed is left out silently. No sentence anywhere in the mail may talk about the research itself: not "이번 주 수집한 자료에서는 … 확인하지 못했다", not "찾아본 자료에서는 … 다루지 못했다", not "그래서 … 적지 않는다", not "영상을 직접 볼 수 없어", in any wording. A gap is reported to the team in the order's `changes.json` (`뉴스레터:` / `확인 필요:`), never in the mail. Why: issue 885 (10/30) went out to every subscriber with two such sentences, because the review missed them and the send was scheduled; a sent mail cannot be recalled. The reviewer should still read for this, but the writer must not depend on that.
- **No copying.** Summarize and link; never paste article sentences or use article photos.
- Tone: the same plain `~다` sentences as the site's 💡. The letter, picks, notices and closing speak to the reader in `~요`.
- **Highlight only what matters (10/19).** Wrap a key phrase in `**…**` and it shows bold with a yellow marker, the same as on the site. One or two per card (at most one per paragraph), and at most one in the letter. A phrase, not a whole sentence. Unmarked text has no highlight.

The site keeps the short 💡 and the newsletter always carries the long, researched one. This split is fixed (decided 10/19): never send the site's short version to Stibee.

## Where the issue (week) label appears

Feedback on the first issue (10/23, from a team member): "10월 4주차" showed up four times in one mail (subject, header, date line, first sentence of the letter). Now it appears **twice**: the subject, and the date line under the header (`2026년 10월 4주차 · 금요일 발행`). The header's right side is empty (the `WEEKLY` label was removed too, 10/23), and **the letter never names the week or the month**; it opens with the content. The site's weekly post is unchanged.

## Layout and tools

Design: the mock newsletter `1006-4` (approved 10/18). The site's weekly post and the newsletter are made from **one order folder** (`local/cardnews/<order>/`, `"kind": "weekly"`): `cardnews.py fetch` reads the zip into `cards.json` (titles, photos, sources, card text, letter and picks from the caption), which both use. Only the newsletter's own writing goes into `newsletter.json`.

```
python3 tools/cardnews/cardnews.py fetch <order>         # zip + caption → cards.json (see post-formats.md, Weekly roundup)
python3 tools/newsletter/newsletter.py init <order>      # newsletter.json skeleton
python3 tools/newsletter/newsletter.py upload <order>    # photos not yet on the site → media (same media.json as the site post)
python3 tools/newsletter/newsletter.py build <order>     # out/stibee.html (open in a browser to preview)
python3 tools/newsletter/newsletter.py shot <order>      # the mail at 390px and 600px → shots/newsletter-*.png; look at every part
```

`newsletter.json`: `letter` (paragraphs to the reader in `~요`; starts as the caption's letter and is rewritten), `picks`, optional `notice` {`title`, `text`, `button`, `url`}, optional `reports` (the week's chosen reader reports, from 10/30: each `url`, `title`, `user` = the name shown on the board, `text` = one or two sentences on what was reported), `cards` (one per card, matched by `no`: `point` = the researched 💡 paragraphs, `sources` [{`label`, `url`}]), optional `closing`. `build` flags cards whose 💡 is empty or has no sources.

The builder writes inline styles (mail apps can drop `<style>`), sends site photos through Jetpack's image server at mail size, shows a vertical video still small and centred with a `▶ … 영상 보기` link, and points our own clips to the site's weekly post (build again after the site draft exists). Fixed parts: the header, the table of contents, the closing with the report button and the gift line, and the footer with Stibee's `$%permalink%$` and `$%unsubscribe%$` (the unsubscribe link must stay: it is an ad-consent mailing).

Format fixed after the first Stibee test mail (10/20, Gmail on iPhone). Keep these when changing the builder, and never hand-edit `stibee.html`: change the builder and build again.

- **Font and text colour sit on the 600px mail box, not only on `<body>`.** Stibee's HTML editor and Gmail drop `<body>` styles, and the mail fell back to a serif font.
- **Pretendard, set by the builder and on every text tag (10/30).** The font stack starts with `Pretendard`, the head links Pretendard's web CSS, and `with_font()` writes `font-family` on every `p`, `h1`–`h4`, `td`, `li`, `a`, `span`, `b` and so on, because Stibee's editor and a paste drop inherited fonts. Weights: titles Bold 700, small labels and the key phrase SemiBold 600, the table of contents and the editor picks Medium 500, body Regular 400, sources, references and footer Light 300. **A web font only reaches clients that load one (Apple Mail and iOS Mail do); Gmail never loads Pretendard and falls back to the system Korean sans.** So check the look in a Stibee test mail on the device that matters, not in Stibee's preview.
- **`build` checks the font itself (10/30).** If any text tag lacks `font-family` or the web font link is missing, it stops with `글꼴 검사 실패`; on success it prints `글꼴 검사 통과`. The reference finished mail is order 1609 (`26.10 5주차`, approved 10/30); rebuilding its saved state with this builder gave 178 text tags, all with the font, and the same cards, notice and video links.
- **`build` also checks for talk about the research itself (10/30).** If the mail's text contains the shapes of such sentences ("수집한 자료", "찾아본 자료", "확인하지 못했다", "직접 볼 수 없어", "자료가 부족", "적지 않는다", "알려진 바 없다" and close forms), it stops with `조사 과정 언급 검사 실패` and lists them; on success it prints `조사 과정 언급 검사 통과`. It is a net, not a definition: it does not catch every wording, so the rule above and the reviewer's reading still apply. It does not flag "적지 않은 …" or a news item that is itself "not yet confirmed". **From 12/5 the same check also stops on the card named as a source** ("카드에 따르면", "카드에서는", "카드가 꼽은/소개한", "캡션·게시물·카드뉴스에 따르면"). It skips brand names that end in 카드 ("현대카드에 따르면" is a real source and passes).
- **Never fix the mail's look in the cloud.** The chef cannot commit, so a font or spacing patch made in its cloud folder (to `out/stibee.html` or to `newsletter.py`) is gone at the next revision's build. That is how the font fix of 10/29 (3rd and 4th revisions) was lost three times. A look change goes into `newsletter.py` through Claude Code; the chef reports it as `꼭 확인:` instead.
- **The highlight is a translucent yellow, `rgba(255,215,6,0.35)`**, not the solid `#fff1a8`. Gmail's dark mode turns the text white but leaves gradients alone, so white text sat on pale yellow and could not be read. The translucent colour looks the same on white and turns a dark ochre on a dark background.
- **Side margins are 20px** (`GUTTER_PX`), on phone and PC alike. With Gmail's own margin added, 32px left the text and photos narrow on a phone. A phone-only margin would need a `<style>` media query, which Gmail does not reliably keep. Photo `width` attributes follow from it (600 − 2 × 20).

## Stibee facts

- Paste `out/stibee.html` into Stibee's HTML editor. A mail made in the HTML editor cannot be saved as a Stibee template, which is fine: the builder is the template.
- `$%permalink%$`, `$%unsubscribe%$` and the like are filled in by Stibee when it sends; a browser preview shows them as text.
- Stibee does not add the address book's footer (sender name, address, phone, unsubscribe) to a mail made in the HTML editor (test mail, 10/20), so our HTML carries its own. An ad mail must show who sent it, and this repository is public, so the builder reads those lines from the site (`GET tp-cardnews/v1/sender`, set with a `POST` of `{"lines": [...]}`) instead of the code. Keep them the same as the address book's "이메일 푸터 정보". If they are missing, `build` warns and the footer shows a red placeholder.
- **Footer decision (10/23): an issue with no ad gets a short footer, in the style of Trend A Word: `© <year> 트렌드포털`, the newsletter contact `contact@trendportal.kr`, the links, and the unsubscribe link. No personal name, phone number or address.** A team member asked to drop the phone number and address, and the owner agreed to follow this reference. An issue that carries an ad is switched with `"ad": true` in `newsletter.json` (decided 10/23): `build` then reads the sender lines (name and contact) from the site's `tp_cn_sender`, puts them in the footer instead, and reminds you to start the Stibee subject with `(광고)`. If the lines cannot be read, the footer shows a red placeholder rather than quietly going out short. Set the flag only when the team says the issue has an ad or sponsored part; when unsure, ask.
  - Risk we accepted: the law (정보통신망법 제50조 제4항) asks for the sender's name and contact only on "영리목적의 광고성 정보", and does not define that term. KISA's guide, as quoted by secondary sources, reads it widely (information about the sender's own goods or services, a business's free newsletter, links to the sender's own site), so "no ad in the issue" may not be enough on its own. Not checked: the guide's own text on newsletters (the copy we found is a scanned image from 2017). Stibee itself does not force the footer.
- The welcome mail (`1006-2c`, a local file) is a Stibee automatic email on the address book's "subscriber added" trigger, sent at once; it reaches only people who subscribe after it is started. Its footer matches the newsletter's short one (10/23: `© 2026 트렌드포털`, the contact mail, Instagram and site links, unsubscribe; no phone number or address). It is written in the file, since that folder is not in the repository. It has no "웹에서 보기" link, because it is not checked that `$%permalink%$` is filled in a Stibee automatic email.
- Stibee has no automatic "latest site posts" block, so links to the site are written into each issue.

## Report event

Readers who send a report that is featured in the newsletter get a Starbucks Americano gift card (notice on the report board, uid 6). Reports are taken Saturday to Thursday, starting with those sent on 10/24; the first featured reports go in the 10/30 issue. Reporters leave an email address that only the operators can see. The welcome mail and every issue's closing mention the gift.
