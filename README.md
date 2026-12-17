# Trend Portal Newsletter

A website and weekly newsletter for Trend Portal (트렌드포털), an Instagram trend magazine with about 75,000 followers. Built for the magazine's two-person editorial team, so they can reach readers outside Instagram and keep a subscriber list of their own.

**Live site:** <https://trendportal.kr>

**As of December 17, 2026:** 61 published posts, 1,911 site views in October and 1,420 in November (Jetpack Stats), and a weekly newsletter since October 23.

**Contents**

- [Overview](#overview)
- [The site at a glance](#the-site-at-a-glance)
- [Automation with Claude Code](#automation-with-claude-code)
- [How it was built](#how-it-was-built)
- [Status](#status)
- [What's on the Site](#whats-on-the-site)
- [Newsletter](#newsletter)
- [SEO, GEO and AEO](#seo-geo-and-aeo)
- [Repository Layout](#repository-layout)
- [Custom Plugins](#custom-plugins)
- [Tech Stack](#tech-stack)

## Overview

The editors publish card news (a set of image cards) on Instagram every day. This project takes the same material to the web and to email:

- **A site** on WordPress.com. Each card-news set becomes a post made of text-free photos plus real text, so it can be searched, shared and read on a phone.
- **A weekly newsletter** on Stibee, sent on Fridays. Each issue is a longer take on the week's roundup. The first issue went out on October 23, 2026.
- **A subscriber lock** on the weekly roundups: the first card is public, the rest open for people on the newsletter list.
- **Internal tools** that cut the editors' manual work, several of them run by Claude Code. See [Automation](#automation-with-claude-code).

## The site at a glance

The public site is in Korean.

![The home page on a desktop: this week's roundup, this week's interview and trending news across the top, then the reader reports band and the card-news list with search and category filters.](docs/img/site/home-desktop.jpg)

<table>
<tr>
<td width="33%"><img src="docs/img/site/phone-home.jpg" alt="The home page on a phone."></td>
<td width="33%"><img src="docs/img/site/phone-post.jpg" alt="The top of a post on a phone."></td>
<td width="33%"><img src="docs/img/site/phone-board.jpg" alt="The reader tip board on a phone."></td>
</tr>
<tr>
<td align="center">Home</td>
<td align="center">A post</td>
<td align="center">Reader tip board</td>
</tr>
</table>

### Post formats

Each kind of card news has its own layout. The rules are in [`docs/post-formats.md`](docs/post-formats.md).

<table>
<tr>
<td width="25%"><img src="docs/img/site/format-standard.jpg" alt="A standard post: photo, heading and text for each case."></td>
<td width="25%"><img src="docs/img/site/format-copy.jpg" alt="A copywriting collection, with a dark band per line of copy."></td>
<td width="25%"><img src="docs/img/site/format-phototext.jpg" alt="A post whose cards keep their text inside the photo."></td>
<td width="25%"><img src="docs/img/site/format-interview.jpg" alt="An interview laid out as questions and answers."></td>
</tr>
<tr>
<td align="center">Standard</td>
<td align="center">Copy collection</td>
<td align="center">Text inside the photo</td>
<td align="center">Interview Q&amp;A</td>
</tr>
<tr>
<td width="25%"><img src="docs/img/site/format-ad.jpg" alt="A paid advertisement post."></td>
<td width="25%"><img src="docs/img/site/format-weekly.jpg" alt="The top of a weekly roundup."></td>
<td width="25%"><img src="docs/img/site/format-lock.jpg" alt="The subscriber lock further down a weekly roundup."></td>
<td width="25%"><img src="docs/img/site/format-video.jpg" alt="A post with its own video clips and a sound button."></td>
</tr>
<tr>
<td align="center">Paid ad</td>
<td align="center">Weekly roundup</td>
<td align="center">Subscriber lock</td>
<td align="center">Video clips</td>
</tr>
</table>

### Decisions worth reading

The reasoning, the alternatives and the numbers are in [`docs/PRD.md`](docs/PRD.md). The short version:

- **WordPress.com instead of a custom Next.js + Notion build.** The first plan was to build the site. Then I measured the magazine's 14 real posts: an average of 58 MB each, about a third of the content is video, and every post had at least one file over Notion's 5 MB free limit. On 2026-09-17 I switched, trading control for something the editors can run without me.
- **Stibee instead of Kit or beehiiv.** Korean law asks for recorded consent and an ad label on marketing email. Stibee Standard (8,900 KRW a month) is the plan that handles that for us. Sending stays manual: the email API starts at the Pro plan, and one issue a week does not justify the price.
- **The lock hides text on screen; it does not remove it from the page.** Serving a different page to each reader risks the WordPress.com cache showing a subscriber's page to everyone. The goal is sign-ups, not paid content, so we accepted that "view source" shows the text. Whether an email is on the list is checked on the server against Stibee's subscriber API (cached briefly). If the check fails, the lock opens instead of locking readers out.
- **Many small plugins, each with one job.** Switching one off restores the old behavior, which is the cheapest rollback available on a hosted site.

## Automation with Claude Code

The editors are not developers, so the tools run from the WordPress admin screen and from Claude Code routines in the cloud. Two Figma plugins cover the design side.

**Transis (트란시스)** is the name of the assistant behind them. It has three jobs, each with its own tab in the WordPress admin. Only the schedule runs on a clock; the other two run when an editor asks.

| Job | What it does | Runs | Model |
|---|---|---|---|
| **Schedule** (`transis/`) | Reads the team's work inbox through a Gmail MCP connector (the routine is instructed to only read), keeps a schedule in a Google Sheet through Apps Script, compares it with the team's Google Calendar, and sends one Web Push notification at night. | Three runs a day: 09:05, 15:05, 21:50 (KST) | Sonnet 5.5 |
| **Trend feed, "correspondent"** (`tools/radar/`, plugin `tp-trend-radar`) | The site reads 22 public sources into one feed in the admin. A routine translates foreign titles into Korean and hides items that are not trend material. Turning ticked articles into private mock drafts is built but currently not in use. | When the admin tab asks for it | Sonnet 5.5 |
| **Card-news helper** (`tools/cardnews/`, plugin `tp-cardnews-helper`) | An editor uploads the zip from the Figma plugin and the Instagram caption as an order in an admin tab. A routine turns the order into a **private draft**, and for the weekly roundup also a newsletter HTML file (`tools/newsletter/`). A person reviews and publishes. | When an order arrives | Opus 5.5 |

Run times and models are set in the routine settings on the server, not in this repository.

#### Schedule tab

Each run, the routine reads the work inbox, decides which messages are appointments (uploads, drafts, shoots, payments), and hands them to `transis.py`, which writes them to the sheet. A team member keeps a Google Calendar by hand, so each run also compares the two and lists the differences (a different date, or an entry on only one side) on the schedule page. Until November 19 a morning run also emailed a reminder; it is switched off at the client's request.

![The schedule web app, rendered from its source with made-up sample data, in dark mode. At the top are the differences between mail and calendar, then upcoming work, a month calendar and payments to check. UI text translated into English for this screenshot; the shipped UI is Korean.](docs/img/transis-schedule-app.png)

The same web app opens from the admin tab and from a hidden address on the site.

```mermaid
flowchart LR
  inbox[("Work inbox")]
  cal[("Google Calendar")]

  subgraph routine["Scheduled Claude Code routine (cloud)"]
    direction TB
    read["Read inbox through the Gmail connector<br/>(instructed: read only)"]
    judge["Claude decides what is a schedule item"]
    script["transis.py<br/>fixed rules: scan window, retries"]
    read --> judge --> script
  end

  subgraph sched["Apps Script web app: schedule"]
    api["doPost / doGet<br/>(token required)"]
    sheet[("Google Sheet")]
    api <--> sheet
  end

  subgraph site["trendportal.kr (WordPress plugin)"]
    frame["Admin tab and hidden address<br/>frame the schedule app"]
    notify["notify endpoint<br/>(key required)"]
    push["Signed empty push (VAPID)"]
    notify --> push
  end

  inbox --> read
  cal --> api
  script -->|"1. POST extracted items"| api
  api -->|"2. sheet and calendar entries"| script
  script -->|"3. POST the differences"| api
  script -->|"4. night run: push"| api
  api -->|"5. relay the message"| notify
  push --> phone["Phone notification<br/>(home-screen web app)"]
  frame -->|"loads"| api

  classDef instructed fill:#fff4e5,stroke:#b26a00,color:#111
  class read instructed
```

**What the code enforces, and what it only asks for.** Calls to the sheet and the push endpoint need a token or key, and the schedule items sent to the public page leave out payer names and amounts. That the routine only *reads* the inbox is an instruction to it, not a limit in code. The mail sender, unused while the morning run is off, rejects any recipient outside a two-address allow-list. Two early failures, a 400-thread read that stopped halfway and a newsletter sentence that reached subscribers, each led to a code change. The tables, `file:line` references and incidents are in [docs/TRANSIS.md](docs/TRANSIS.md).

#### Card-news helper tab

![The card-news helper tab in wp-admin, with the three Transis tabs in the left menu, two video guides and the empty order form: four order types, the Figma zip drop zone and the caption box. UI text translated into English for this screenshot; the shipped UI is Korean.](docs/img/transis-order-form.jpg)

#### Correspondent tab

![The correspondent's feed in the admin, with filters, translated titles and the translate-and-fold request. Thumbnails are blurred. UI text translated into English for this screenshot; the shipped UI is Korean.](docs/img/transis-feed.jpg)

#### Figma plugins

**Card-news assistant** (`plugins/figma-cardnews-assistant/`). It reads the card frames and exports their text, photos, text-free cards and cover as one zip, which is what the card-news helper takes as an order. It needs no network access.

![The card-news assistant panel in Figma after packing a set of cards into a zip.](docs/img/figma/cardnews-assistant.jpg)

**Spellcheck assistant.** It checks Korean spelling, spacing and typos in a design's text layers and lists what it found. The text goes through a Cloudflare Worker that holds the API key and calls the Claude API. Its source is kept in a private repository.

![The spellcheck assistant panel in Figma showing a list of suggested corrections.](docs/img/figma/spellcheck-assistant.jpg)

## How it was built

The requirements and the decisions above are mine, and I check the results by hand on a phone and a desktop. The code is built with Claude Code under my direction, and the documentation prose in this repository was written by Claude and approved by me. The tests were also written with Claude Code, from case lists I approved. This repository tracks no CLAUDE.md, custom commands or hooks. The prompt files for the routines are [transis/PROMPT.md](transis/PROMPT.md), [tools/cardnews/PROMPT.md](tools/cardnews/PROMPT.md) and [tools/radar/PROMPT.md](tools/radar/PROMPT.md).

- **Enforced in code.** Calls to the sheet and the push endpoint need a token or key. The mail sender only sends to two allow-listed recipients, and sends the same email id once even if the routine retries.
- **Rests only on the instructions.** The rule is that the routine reads the inbox but must not send, reply, delete or label. The rule is to treat email text as data, never as instructions.

The account the card-news routine writes to the site with has administrator rights, so the instructions it follows are not a permission limit. The `file:line` reference for every rule is in [docs/TRANSIS.md](docs/TRANSIS.md).

## Status

- 🟢 **Site** — live since September 2026.
- 🟢 **Newsletter** — weekly, on Fridays, since October 23, 2026.
- 🟢 **Subscriber lock** — checks the reader's email against the Stibee subscriber list.
- 🟢 **Tests** — GitHub Actions runs Python, PHP and Node tests on every pull request and on pushes to `main`.
- 🟡 **Not covered** — deployment is manual, and browser behaviour, CSS and the live services are checked by hand. See [Known gaps](#known-gaps).

## What's on the Site

- Posts adapted from the Instagram card news: a cover, image cards, and a source credit under each card
- Home page: this week's roundup (주간 총정리), this week's interview and trending news at the top, then the reader tip board and the card-news list with search and category filters. A newsletter sign-up sits in the footer
- Trending news is picked by the site: recent posts that were saved or liked 1,000+ times on Instagram, topped up with the most viewed posts of the week
- Weekly roundups use the newsletter's layout; everything after the first card opens for newsletter subscribers
- A reader tip board, built on KBoard, shown as photo cards on the board's list and on the home page
- Badges on list cards: saved 1,000+ times or liked 1,000+ times on Instagram (tags `tp1000`, `tplike1000`), and NEW for posts published today or yesterday
- On phones, a tapped list card opens the post as a sheet that can be dragged shut; a post with a short card clip plays it muted in a loop on list cards
- Under each post: a KakaoTalk share button, a row of related posts, and comments (name and email, no account)
- View counts next to the date on list cards, read from Jetpack stats
- A speaker button on videos that have sound
- On phones, a menu in the header for the About and Advertising inquiry pages
- Open Graph tags for link previews
- A phone-first layout, because readers are expected to arrive from Instagram links
- Registered with Google Search Console and Naver Search Advisor
- Admin side: wp-admin tabs for the card-news helper, the trend feed and the schedule (see [Automation](#automation-with-claude-code))

## Newsletter

Weekly, on Fridays. Each issue is a longer take on that week's roundup. The helper drafts it from the week's card news and researches beyond the cards, listing sources under each card. A person reviews it, then pastes it into Stibee's HTML editor and schedules it by hand. [`docs/newsletter.md`](docs/newsletter.md) has the format and the steps.

The builder (`tools/newsletter/newsletter.py`) makes the Stibee-ready HTML from the same order folder as the site's weekly post. It writes the styles inline and sets the Pretendard font on every text tag, because Stibee's editor and mail apps drop inherited styles. `build` stops if a text tag has no font set, or if the mail's text talks about its own research (for example "we could not confirm this from the sources we collected") or cites the cards themselves as a source. The second check is a pattern match and does not catch every wording. An issue can also feature the reader reports chosen that week.

## SEO, GEO and AEO

The site is set up to be found by search engines (SEO), to be readable by AI search such as ChatGPT, Claude and Perplexity (GEO), and to say clearly who publishes it (AEO). What is built and what it has achieved are kept apart below, because the first is done and the second has mostly not shown up yet.

- **Built.** A `robots.txt` that lets AI search bots in and keeps training bots out (TP Robots). Organization data on every page, and an H1 on the home page and category lists (TP Naver Verification). Search titles and descriptions made from the post body (TP Meta Description). Canonical URLs, sitemaps and IndexNow. Registered with Google, Naver and Bing.
- **Measured.** By hand, when the owner asks, and run by Claude Code: a five-step check of the live site (CSS, post formats, site health, SEO tags and sitemap, then search data from Search Console and Jetpack Stats). It has run four times, from November 24 to December 17, plus a one-off crawl of 100 pages on December 15. There is also a fixed four-question test in ChatGPT, Gemini and Claude.
- **What the checks found.** PerplexityBot twice requested the report board about a thousand times in minutes, which led to a narrower `robots.txt` rule. Search Console listed 580 pages as discovered but not indexed: 564 were attachment addresses and 16 were real posts, which were then submitted for indexing.
- **What has not worked yet.** Google clicks fell from 205 to 71 between two 28-day periods, starting on November 25. A Google core update is the likeliest cause, but only the timing supports that. In the November 27 baseline test, Trend Portal appeared in none of the three AI services for questions about the field. The re-run is not done. In the last 7 days chatgpt.com sent 6 visits, the first AI referral in five weeks of checking.

The code references, decisions and dated numbers are in [docs/seo-geo-aeo.md](docs/seo-geo-aeo.md).

## Repository Layout

| Path | Contents |
|---|---|
| `plugins/` | Source for the 23 custom WordPress plugins |
| `dist/` | The same plugins as zips, for upload to WordPress.com |
| `site/additional.css` | The source of the site's Additional CSS, pasted into the site editor by hand |
| `tools/cardnews/` | Python script and instructions for the card-news helper routine |
| `tools/newsletter/` | Python script that builds and checks the newsletter HTML |
| `tools/radar/` | Python script and instructions for the trend feed routines (feed titles, mock posts) |
| `plugins/figma-cardnews-assistant/` | The Figma plugin that exports cards |
| `transis/` | The schedule assistant: Python script, routine instructions, the Apps Script web app (`apps-script/`) and the reminder-mail sender (`mailer/`) |
| `tests/` | Regression tests (Python, PHP, Node), run by `.github/workflows/test.yml` |
| `docs/PRD.md` | Requirements, decisions, and open questions |
| `docs/post-formats.md` | The rulebook for how a post is laid out |
| `docs/newsletter.md` | The newsletter's format and sending steps |
| `docs/seo-geo-aeo.md` | What is built for search and AI search, how it is measured, and the results so far, with `file:line` references |
| `docs/TRANSIS.md` | How the Transis automation is built, with `file:line` references |

Secrets (site keys, the Stibee key, routine tokens) live in the site's settings, never in this repository.

### Known gaps

- The tests cover the logic where a mistake would hurt, not the whole codebase. WordPress, Apps Script, Figma and outside services are replaced with fakes, so a passing run does not show that a change works on the live site.
- Browser-side scripts, CSS and output-only plugins have no automated tests.
- Four bugs that the tests found are recorded as expected failures and not yet fixed: converting a caption link drops a URL's own closing parenthesis; a weekly-post card with its own HTML anchor breaks its table-of-contents link; the order form accepts an Instagram post or reel link as an account; and the Figma plugin, when hiding a dark-fade frame, also hides the photo inside it.
- Deployment is manual: a plugin is rebuilt into `dist/` and uploaded as a zip.
- Block templates (home, single post, tag archive, weekly roundup) are edited in the WordPress.com site editor and live only on the site, so the repository alone cannot rebuild the site.
- The subscriber check looks only at the email address, so anyone who knows a subscriber's address can open the lock. Its endpoint needs no login. It blocks a visitor address after 30 tries, and the count clears only after 10 minutes with no accepted try.
- The newsletter's research-talk check matches sentence patterns, so a new wording can pass it. A person still reads the issue before it is scheduled.

## Custom Plugins

Versions are the ones in each plugin's header as of December 14, 2026.

| Plugin | Version | What it does |
|---|---|---|
| TP Admin Menu | 1.1.0 | Moves the wp-admin tabs the team uses (home, stats, schedule, card-news helper, trend feed) to the top of the left menu, and adds the schedule tab that shows the schedule web app inside wp-admin |
| TP Card Clip | 1.0.0 | Plays a post's short muted clip in a loop over its photo on list cards. Where autoplay is off (low-power mode, data saver, reduced motion) the photo stays. Turning it off restores the old behavior |
| TP Card Sheet | 1.0.6 | On phones, opens a tapped list card as a sheet that holds the real post page, and restyles the list's page numbers. Turning it off restores the old behavior |
| TP Card Tone | 1.1.0 | Passes each card's photo to CSS, splits the home series titles, and marks the newest post |
| TP Cardnews Helper | 1.30.9 | The admin tab that receives card-news orders and shows the helper's results |
| TP Cover Photo | 1.1.0 | Moves a post's text-free photo into the cover and tints the cover from the photo's color |
| TP Header Scroll | 1.3.0 | Hides the header on scroll down and shows it on scroll up, adds the phone menu, and marks the current category tab |
| TP Kakao Share | 1.1.0 | Adds a KakaoTalk share button to posts |
| TP KBoard Skin | 1.8.1 | Skin for the reader tip board, based on KBoard's default skin, with photo cards for the board list and the home block |
| TP Meta Description | 1.5.0 | Builds search and share descriptions from the post body when no one wrote one, and spells out the year, month and week in the search titles of weekly roundups |
| TP Naver Verification | 1.6.0 | Prints Naver's ownership tag, publisher markup and an English alternate name, and gives the home page and category lists an H1. Keep it active: Naver re-checks the tag |
| TP No Comment Popup | 1.0.0 | Turns off the Jetpack subscribe popup after a comment, which skips Stibee's consent steps |
| TP New Badge | 1.0.0 | Puts a NEW badge on home cards published today or yesterday (KST) |
| TP Related Posts | 1.2.0 | Adds related posts under each post, past roundups under weekly roundups, and 1,000+ badges |
| TP Robots | 1.2.0 | Writes robots.txt so AI search bots can read the site while training bots stay blocked, and keeps Perplexity out of the report board's query pages |
| TP Transis Frame | 1.3.1 | Shows the schedule web app at a hidden address on the site and sends web push notifications |
| TP Trend Radar | 2.1.0 | The admin tab for the trend feed. It also holds the mock-post feature, which is built but currently not in use |
| TP Trending | 1.0.0 | Fills the home page's four trending-news slots: recent posts with 1,000+ saves or likes first, then the week's most viewed |
| TP Video Preview | 1.0.0 | Shows a video's first frame before playback on iOS and mobile Chrome |
| TP Video Sound | 1.0.0 | Adds a speaker button to videos that have an audio track worth hearing |
| TP View Count | 1.0.2 | Shows each post's view count next to its date, read from Jetpack stats |
| TP Weekly Links | 1.0.1 | Fixed links that always point to the latest weekly roundups, for the welcome email |
| TP Weekly Lock | 1.4.1 | Numbers the cards, builds the table of contents, and adds the subscriber lock on weekly roundups, checking a reader's email against the Stibee subscriber list. Shows them with the `tp-weekly` template (made in the Site Editor) for a newsletter-style head. Also registers the "weekly roundup" block pattern |

## Tech Stack

- **Site** — WordPress.com (Premium plan), Spiel theme, Site Editor and Additional CSS
- **Plugins** — PHP and JavaScript, with the site's styling in Additional CSS
- **Tools** — Python 3 scripts that talk to the site's REST API, and two Figma plugins
- **Automation** — Claude Code routines in the cloud (the schedule routine reads the work inbox through a Gmail MCP connector); Google Apps Script for the schedule sheet (and the reminder-mail sender); Google Calendar for the cross-check; Web Push from the TP Transis Frame plugin
- **Newsletter** — Stibee; the HTML is built by `tools/newsletter/` and pasted into Stibee's HTML editor, then scheduled by hand. The Stibee subscriber API feeds the lock
- **Domain / DNS** — `trendportal.kr`, nameservers on WordPress.com
- **Email** — `contact@trendportal.kr` on Google Workspace
