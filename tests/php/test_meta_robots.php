<?php
/** 검색 설명·검색 제목(meta-description)과 robots.txt 수정(robots). */

require_once __DIR__ . '/../../plugins/tp-meta-description/tp-meta-description.php';
require_once __DIR__ . '/../../plugins/tp-robots/tp-robots.php';

test(
	'meta: drops labels, profile cards, source lines, figures and scripts',
	function () {
		$html = '<!-- wp:paragraph --><p class="tp-wk-issue">WEEKLY</p><!-- /wp:paragraph -->'
			. '<div class="tp-ad-profile"><p>광고주 카드</p></div><p class="x tp-source">출처</p>'
			. '<figure><figcaption>사진 설명</figcaption></figure><script>var a;</script><p>본문입니다.</p>';
		same( '본문입니다.', tp_md_build_description( $html ) );
	}
);

test(
	'meta: drops ad and notice paragraphs, and unwraps the interview label',
	function () {
		$html = '<p>[광고] 이 글은 유료 광고입니다.</p><p>📢공지 : 매주 월요일</p><p>[ 🔎 트포 인터뷰 : 가짜상회 ]</p><p>안녕하세요.</p>';
		same( '트포 인터뷰 : 가짜상회. 안녕하세요.', tp_md_build_description( $html ) );
	}
);

test(
	'meta: line breaks and paragraph ends become spaces',
	function () {
		same( '다녀왔습니다. 많은 사람 & 소리', tp_md_build_description( '<p>다녀왔습니다.<br/>많은</p><p>사람 &amp; 소리</p>' ) );
	}
);

test(
	'meta: a weekly post uses the editor letter only',
	function () {
		same( '편지입니다.', tp_md_build_description( '<p>머리</p><div class="a tp-wk-letter"><p>편지입니다.</p></div><ol><li>목차</li></ol>' ) );
	}
);

test(
	'meta: cuts long text at a word boundary within 150 characters',
	function () {
		$out = tp_md_build_description( '<p>' . str_repeat( '가나다라 ', 60 ) . '</p>' );
		same( str_repeat( '가나다라 ', 29 ) . '가나다라…', $out );
		same( str_repeat( '가', 150 ) . '…', tp_md_build_description( '<p>' . str_repeat( '가', 200 ) . '</p>' ) );
	}
);

test(
	'meta: a page that is only a board shortcode has no description',
	function () {
		same( '', tp_md_build_description( "<!-- wp:shortcode -->\n[kboard id=1]\n<!-- /wp:shortcode -->" ) );
	}
);

test(
	'meta: fills an empty description but never replaces one a person wrote',
	function () {
		$GLOBALS['WP']['singular'] = true;
		$given                     = array( 'description' => '원래 값' );

		$GLOBALS['WP']['post'] = new WP_Post( 101, '<p>본문</p>' );
		same( array( 'description' => '본문' ), tp_md_seo_meta( $given ) );

		$GLOBALS['WP']['post'] = new WP_Post( 102, '<p>본문</p>', '요약' );
		same( $given, tp_md_seo_meta( $given ) );

		$GLOBALS['WP']['post']                                    = new WP_Post( 103, '<p>본문</p>' );
		$GLOBALS['WP']['meta']['103:advanced_seo_description'] = '직접 쓴 설명';
		same( $given, tp_md_seo_meta( $given ) );
		same( '직접 쓴 설명', tp_md_og_description( array() )['og:description'] );
	}
);

test(
	'meta: spells out the week label in the search title',
	function () {
		same( '총정리 (2026년 12월 1주차)', tp_md_expand_week_label( '총정리 (26.12 1주차)' ) );
		same( '총정리 (2027년 1월 2주차)', tp_md_expand_week_label( '총정리 (27.01  2주차)' ) );
		same( '버전 (1.2)', tp_md_expand_week_label( '버전 (1.2)' ) );
	}
);

const ROBOTS_INPUT = "User-agent: *\nDisallow: /wp-admin/\n\nUser-agent: GPTBot\nUser-agent: PerplexityBot\nDisallow: /\n\nUser-agent: Google-Extended\nDisallow: /\n\nSitemap: https://example.com/sitemap.xml\n";

test(
	'robots: removes only the two unblocked bots and keeps the others blocked',
	function () {
		$out = tp_robots_strip_agents( ROBOTS_INPUT, tp_robots_unblock_agents() );
		contains( "User-agent: GPTBot\nDisallow: /", $out );
		contains( 'Sitemap: https://example.com/sitemap.xml', $out );
		lacks( 'PerplexityBot', $out );
		lacks( 'Google-Extended', $out );
		// Google-Extended 그룹이 통째로 빠져야 한다. 주인 없는 Disallow가 남으면 위 그룹에 붙어 버린다
		same( 2, substr_count( $out, 'Disallow' ) );
	}
);

test(
	'robots: allows the search bots, and limits PerplexityBot on report query pages only',
	function () {
		$out = tp_robots_filter( ROBOTS_INPUT, true );
		contains( 'User-agent: OAI-SearchBot', $out );
		contains( "User-agent: PerplexityBot\nAllow: /\nDisallow: /report/?\n", $out );
		same( 1, substr_count( $out, 'PerplexityBot' . "\n" ) );
		contains( "User-agent: GPTBot\nDisallow: /", $out );
	}
);

test(
	'robots: a site hidden from search engines is left alone',
	function () {
		same( ROBOTS_INPUT, tp_robots_filter( ROBOTS_INPUT, false ) );
	}
);
