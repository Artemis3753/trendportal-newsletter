# SEO, GEO and AEO: what is built, how it is measured, what it has and has not done

This page backs up the README's "SEO, GEO and AEO" section. Code is referenced as `file:line`. Live-site facts were read from the public site on December 17, 2026, and Google Search Console (GSC) numbers were read the same day.

- **SEO** — being found and indexed by Google, Naver and Bing.
- **GEO** (generative engine optimization) — being readable and citable by AI search such as ChatGPT, Claude, Perplexity and Gemini.
- **AEO** (answer engine optimization) — giving machines clear facts about who the publisher is, so an answer can name it correctly.

**Built is not the same as working.** Everything under "What is built" is in place and was checked. Whether it earns more search traffic or AI citations is a separate question, answered under "What the measurements show", and so far the answer is mostly no.

## What is built

| Area | What | Where |
|---|---|---|
| Titles and descriptions | Builds a search description from the post body when nobody wrote one. Weekly roundups get the year, month and week spelled out in the `<title>`. Share previews use the same description | `plugins/tp-meta-description/tp-meta-description.php:33`, `:124`, `:138`, `:219` |
| Share image text | Gives the Open Graph image an `alt` when the photo has none | `plugins/tp-meta-description/tp-meta-description.php:195` |
| Publisher identity | An Organization block on every page that is not a 404 or a search result: Korean name, English alternate name, URL, contact email. It shares one `@id` with the Organization Jetpack prints on the home page, so the two read as one company | `plugins/tp-naver-verification/tp-naver-verification.php:37` |
| English alternate name | Adds `alternateName` to the WebSite block that Jetpack prints | `plugins/tp-naver-verification/tp-naver-verification.php:116` |
| Headings | The home page's header logo is wrapped in an H1 with no visual change. Category lists get their category name as H1 | `plugins/tp-naver-verification/tp-naver-verification.php:146`, `:171` |
| Naver ownership | Prints Naver's verification tag | `plugins/tp-naver-verification/tp-naver-verification.php:20` |
| AI crawler policy | Search and on-demand bots are allowed, training bots stay blocked (see the decisions below) | `plugins/tp-robots/tp-robots.php:56`, `:105` |
| Canonical URLs | Jetpack's canonical-URL module, switched on in the site settings. Not custom code | live site |
| Fast re-crawl | The IndexNow plugin submits public posts to Bing when they are published or edited. Not custom code | live site |
| Search engine registration | Google Search Console (domain property), Naver Search Advisor and Bing Webmaster Tools, each registered, with sitemaps submitted (see `docs/PRD.md` section 7.2) | live site |
| Tests | Description building, the search title, and the robots.txt rules run in CI | `tests/php/test_meta_robots.php` |

Posts also carry `Article`, `BreadcrumbList` and `Person` data and weekly roundups carry `NewsArticle`. None of that is written in this repository: it comes from the platform and from TP Weekly Lock, so it is listed here only because it was checked on the live page.

### Checked on the live site (December 17, 2026)

- `robots.txt` lists `sitemap.xml` and `news-sitemap.xml`. It allows OAI-SearchBot, ChatGPT-User, Claude-SearchBot, Claude-User, Perplexity-User and Google-Extended, and blocks GPTBot, ClaudeBot, CCBot and the other training bots. PerplexityBot has its own group that blocks only `/report/?`.
- The home page has one canonical, one meta description, an H1, and WebSite, Organization, ContactPoint and SearchAction blocks.
- A sample post (`/archives/127/`) has its own canonical, plus Article, BreadcrumbList and Person.
- `sitemap-1.xml` lists 66 URLs: 61 posts, 4 pages and the home page. That equals the published count.
- A one-time crawl of 100 pages on December 15 found no non-200 responses and no broken internal links, and the JSON-LD on the pages it read (144 blocks) parsed without errors. That crawl script was deleted afterwards and is not in the repository.

## Decisions and why

- **Search bots in, training bots out.** A search bot (OAI-SearchBot, Claude-SearchBot, PerplexityBot) reads a page when someone asks a question and can cite it. A training bot (GPTBot, ClaudeBot) copies pages into model training and gives nothing back. Blocking the second group does not hide the site from AI answers; blocking the first would.
- **Google-Extended is open.** That token controls both Gemini training and whether the Gemini app can use Google's index as a source. We chose to allow it knowing training is included. It has no effect on Google's AI Overviews, which follow Googlebot. Reasoning is in the comments at `plugins/tp-robots/tp-robots.php:27`.
- **The rules are added at the very end of `robots.txt`.** WordPress.com and Jetpack write the file, so TP Robots edits it last (`plugins/tp-robots/tp-robots.php:128`, priority `PHP_INT_MAX`) instead of fighting over the same option.
- **PerplexityBot gets its own group.** Twice (November 28 and December 4) it requested the report board's `/report/` pages hundreds to about a thousand times in 5 to 10 minutes. The platform answered some of those with 429. Blocking only `/report/?` (board pages with a query string) stops the pile-up and leaves the board's front page and the rest of the site open. The board is the site's main goal, so no other bot is restricted there.
- **No `llms.txt`.** The evidence that AI services read it is weak, so it was not added. If that changes, it is a small file.

## How it is measured

There is no schedule. A check runs when the owner asks for it, usually on a Thursday, and was done by Claude Code against the live site. It has run on November 24 and 27 and December 5 and 17, plus the one-off crawl on December 15. The steps:

1. **CSS in sync:** `tools/cardnews/css-sync.py` compares the live Additional CSS with `site/additional.css`. Exit code 0 means they match.
2. **Post formats and media:** every post is read through the REST API, its format classes are checked against the live CSS, and every image and video address gets a HEAD request.
3. **Visual check:** posts changed since the last check are captured at phone and desktop widths and looked at by eye.
4. **Site health:** main URLs return 200, PHP fatal errors and 5xx responses over 7 days, Jetpack Scan, backups.
5. **Search:** `robots.txt`, sitemap count against the published count, `news-sitemap.xml`, meta tags and JSON-LD on sample pages, search-engine referrals in Jetpack Stats, then GSC (impressions, clicks, average position, index coverage) and the 429 count in the site logs.

The AI-visibility test is separate and is not automated. Four questions are asked in a fixed order in ChatGPT, Gemini and Claude: a 2030s-audience collaboration magazine list, narrowed to 30,000 to 200,000 followers, narrowed to trend and marketing curation, narrowed to weekly card news. Each answer is read for whether Trend Portal appears. The first run was on November 27 and is the baseline. The re-run is planned for the second to fourth week of December. The 10-question by 4-service result sheet is still empty.

## What the measurements show

Good news and bad news are both listed on purpose.

**Problems the measurements found, and what was done**

- **Crawler pile-ups.** The 429 counts showed PerplexityBot bursts, which led to TP Robots 1.2.0 (commit `7160645`). The 24-hour 429 count was 80 on December 17. The five PerplexityBot requests in it were for `/about/`, the home page and a post, not `/report/?`, so the rule is not what produced them.
- **Pages Google found but did not index.** GSC listed 580 URLs as "discovered, currently not indexed" on December 15. 564 of them were attachment addresses from the image and video sitemaps (a sample of 30, 29 redirect to the file itself). 16 were real posts published October 12 to 30 with no crawl record. Indexing was requested for them: 14 were accepted, 498 was refused for the daily quota and was accepted on December 17, and 1359 returned a "Soft 404" in the live test twice with a 200 response, normal body and no `noindex`. The cause is not known. Whether the requests worked can be checked from December 22 to 29. The image sitemap's redirecting addresses are still unresolved and their effect on ranking is not measured.
- **A test that cannot answer.** Calling a search bot by name with `curl` returns 403 for every one of them, because the platform blocks fake bots by IP. So that test cannot say whether a real bot is blocked, and the checks above read logs and GSC instead.

**Results so far**

- **Google traffic fell sharply and the cause is not proven.** In GSC, clicks over the last 28 days (November 18 to December 15) were 71 against 205 in the 28 days before, and impressions were about 1,020 against 3,660. The drop starts on November 25 (impressions 83 to 33, average position 7.3 to 16.0), after Google's November core update finished on November 24. TP Robots went live on November 26, after the drop had begun, so the robots change is not what started it. No manual action, no security issue, no crawl errors on the host and `robots.txt` was normal, so crawling problems on our side are not what the data shows. A core update is the likeliest explanation, but only the timing supports it.
- **AI search sends almost nothing.** In Jetpack Stats the 7 days to December 17 had 36 search visits (Naver 28, Google 5, Bing 3) and 6 from chatgpt.com, the first AI referral in the five weeks checked. That is 6 visits, so it is not evidence of a trend.
- **The AI test has one data point.** On November 27 Trend Portal appeared in none of the three services for the field questions, though searching its name finds the site. The answers cited ad-marketplace listing sites rather than our pages. No re-run has been done, so nothing can be said about improvement.
- **Index count is still small.** 103 URLs indexed on December 17. About 1,060 are listed as not indexed, most of them the attachment addresses above.
- **GSC's AI features report** (September 28 to December 15) shows 28 clicks and 590 impressions. It does not say which AI product sent them.

## What cannot be settled from here

- Why Google lowered the site is Google's decision and it does not give site-level reasons.
- Whether an AI service cites us cannot be read from a log. It takes a repeated, hand-run question set, and answers vary from run to run.
- The platform's 429 rate limit applies before any code on the site runs. A support request to raise the limit was not sent.
- Server response times seen on December 17 (5 to 14 seconds) came from the author's own network, not the site.
