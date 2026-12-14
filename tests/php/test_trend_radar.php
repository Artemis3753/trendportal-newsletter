<?php
/** 트렌드 레이더: 정보원 응답 파싱, 날짜, 사진 주소. */

require_once __DIR__ . '/../../plugins/tp-trend-radar/tp-trend-radar.php';

function radar_fixture( $name ) {
	return file_get_contents( __DIR__ . '/../fixtures/' . $name );
}

const RADAR_AT_10_KST = 1791766800; // 2026-10-12 10:00 KST = 01:00 UTC

test(
	'radar: RSS items with a photo from media:content, enclosure or the body',
	function () {
		$items = tp_radar_parse( 'rss', radar_fixture( 'radar_rss.xml' ) );
		same( array( 'Media photo', 'https://example.com/a', RADAR_AT_10_KST, 'Summary A', 'https://example.com/a.jpg' ), $items[0] );
		same( 'https://example.com/b.jpg', $items[1][4] );
		same( 'https://example.com/c.jpg', $items[2][4] );
		same( 3, count( $items ) );
	}
);

test(
	'radar: Atom entries',
	function () {
		same(
			array( array( 'Atom entry', 'https://example.com/atom', RADAR_AT_10_KST, 'Atom summary', '' ) ),
			tp_radar_parse( 'rss', radar_fixture( 'radar_atom.xml' ) )
		);
	}
);

test(
	'radar: news sitemap, plain or still gzipped',
	function () {
		$xml      = radar_fixture( 'radar_sitemap.xml' );
		$expected = array( array( '사이트맵 기사', 'https://example.com/news/1', RADAR_AT_10_KST, '', '' ) );
		same( $expected, tp_radar_parse( 'sitemap', $xml ) );
		same( $expected, tp_radar_parse( 'sitemap', gzencode( $xml ) ) );
	}
);

test(
	'radar: Google Trends uses the first article link and skips terms without news',
	function () {
		same(
			array( array( '[검색 급상승 500+] 가짜 검색어', 'https://example.com/n1', RADAR_AT_10_KST, '첫 기사 / 둘째 기사', 'https://example.com/t.jpg' ) ),
			tp_radar_parse( 'gtrends', radar_fixture( 'radar_trends.xml' ) )
		);
	}
);

test(
	'radar: WP JSON with markup printed in front of it',
	function () {
		$body = '<style>.a{}</style>' . json_encode(
			array(
				array(
					'date'    => '2026-10-12T10:00:00',
					'link'    => 'https://example.com/pop',
					'title'   => array( 'rendered' => '팝업' ),
					'excerpt' => array( 'rendered' => '<p>요약</p>' ),
				),
			)
		);
		same( array( array( '팝업', 'https://example.com/pop', RADAR_AT_10_KST, '<p>요약</p>', '' ) ), tp_radar_parse( 'wpjson', $body ) );
	}
);

test(
	'radar: a broken or non-feed response gives an empty list',
	function () {
		same( array(), tp_radar_parse( 'rss', '<rss><channel><item>' ) );
		same( array(), tp_radar_parse( 'rss', 'Access denied' ) );
		same( array(), tp_radar_parse( 'wpjson', 'Access denied' ) );
	}
);

test(
	'radar: a date without a time zone is read as Korea time',
	function () {
		same( RADAR_AT_10_KST, tp_radar_when( '2026-10-12 10:00:00' ) );
		same( RADAR_AT_10_KST, tp_radar_when( '2026-10-12T10:00' ) );
		same( RADAR_AT_10_KST, tp_radar_when( '2026-10-12T01:00:00+00:00' ) );
		same( 0, tp_radar_when( '' ) );
		same( 0, tp_radar_when( 'no date' ) );
	}
);

test(
	'radar: thumbnails go through the resizer, except hosts it refuses',
	function () {
		same( 'https://i0.wp.com/example.com/a.jpg?resize=400,250&ssl=1', tp_radar_thumb( 'http://example.com/a.jpg?w=2000' ) );
		same( 'https://i.ytimg.com/vi/x/hq.jpg', tp_radar_thumb( 'https://i.ytimg.com/vi/x/hq.jpg' ) );
		same( '', tp_radar_thumb( '/relative.jpg' ) );
		same( '', tp_radar_thumb( 'data:image/png;base64,AAAA' ) );
	}
);
