<?php
/** 주간 총정리 잠금: 본문 변환, 구독자 명단, 확인 API. */

require_once __DIR__ . '/../../plugins/tp-weekly-lock/tp-weekly-lock.php';

/** 카드 n장짜리 가짜 주간 글 */
function wk_post( $titles, $end = true ) {
	$html = '<div class="tp-wk"><nav class="tp-wk-tocbox"></nav>';
	foreach ( $titles as $title ) {
		$html .= '<div class="wp-block-group tp-wk-item"><h2>' . $title . '</h2><p>본문 ' . $title . '</p></div>';
	}
	return $html . ( $end ? '<div class="tp-wk-end"><p>맺음말</p></div>' : '' ) . '</div>';
}

/** 잠긴 칸 안쪽만 잘라낸다 */
function wk_locked( $html ) {
	$from = strpos( $html, '<div class="tp-wk-locked">' );
	$to   = strpos( $html, '<div class="tp-wk-gate">' );
	return false === $from ? '' : substr( $html, $from, $to - $from );
}

test(
	'weekly: cards get numbers, ids and table of contents in order',
	function () {
		$out = tp_wk_transform( wk_post( array( '첫째', '둘째', '셋째' ) ) );
		contains( '이번 주 3가지', $out );
		foreach ( array( '01' => '첫째', '02' => '둘째', '03' => '셋째' ) as $num => $title ) {
			contains( '<li><a href="#wk-' . $num . '"><span>' . $num . '</span> ' . $title . '</a></li>', $out );
			contains( '<div id="wk-' . $num . '" class="wp-block-group tp-wk-item"><p class="tp-wk-num">' . $num . '</p><h2>' . $title . '</h2>', $out );
		}
	}
);

test(
	'weekly: only the first card is open, the ending stays outside the lock',
	function () {
		$out    = tp_wk_transform( wk_post( array( '첫째', '둘째', '셋째' ) ) );
		$locked = wk_locked( $out );
		lacks( '본문 첫째', $locked );
		contains( '본문 둘째', $locked );
		contains( '본문 셋째', $locked );
		lacks( '맺음말', $locked );
		contains( '맺음말', $out );
		contains( '나머지 2가지', $out );
	}
);

test(
	'weekly: cards are locked even without an ending block',
	function () {
		$out = tp_wk_transform( wk_post( array( '첫째', '둘째' ), false ) );
		contains( '본문 둘째', wk_locked( $out ) );
		same( substr_count( $out, '<div' ), substr_count( $out, '</div>' ), 'div balance' );
	}
);

test(
	'weekly: a single card is not locked',
	function () {
		lacks( 'tp-wk-lock', tp_wk_transform( wk_post( array( '하나' ) ) ) );
	}
);

test(
	'weekly: content without cards is returned unchanged',
	function () {
		$html = '<div class="tp-wk"><p>카드 없음</p></div>';
		same( $html, tp_wk_transform( $html ) );
	}
);

test(
	'weekly: h4 is promoted to h3 and keeps its attributes',
	function () {
		contains( '<h3 class="x">주목</h3>', tp_wk_transform( '<div><h4 class="x">주목</h4></div>' ) );
	}
);

test(
	'weekly: a dollar sign in a card title survives in the table of contents',
	function () {
		contains( '<span>01</span> $1 상점</a>', tp_wk_transform( wk_post( array( '$1 상점' ) ) ) );
	}
);

// 카드에 편집기의 HTML 앵커가 있으면 그 id를 그대로 두는데, 목차는 여전히 #wk-01을 가리킨다
expected_failure(
	'weekly: every table of contents link points at an existing id (card with its own anchor)',
	function () {
		$out = tp_wk_transform( '<div><nav class="tp-wk-tocbox"></nav><div class="tp-wk-item" id="mine"><h2>A</h2></div></div>' );
		preg_match_all( '/href="#([^"]+)"/', $out, $links );
		foreach ( $links[1] as $target ) {
			if ( 'newsletter' !== $target ) {
				contains( 'id="' . $target . '"', $out );
			}
		}
	}
);

// ── 구독자 명단 ──

function wk_configure() {
	update_option( TP_WK_OPT_KEY, 'fake-key' );
	update_option( TP_WK_OPT_LIST, '12345' );
}

function wk_reply( $body, $code = 200 ) {
	return array(
		'code' => $code,
		'body' => is_string( $body ) ? $body : json_encode( $body ),
	);
}

function wk_hash( $email ) {
	return hash( 'sha256', $email );
}

test(
	'subscribers: missing or malformed settings return null without a request',
	function () {
		same( null, tp_wk_subscribers() );
		update_option( TP_WK_OPT_KEY, 'fake-key' );
		update_option( TP_WK_OPT_LIST, '12345/../x' );
		same( null, tp_wk_subscribers() );
		same( 0, count( $GLOBALS['WP']['requests'] ) );
	}
);

test(
	'subscribers: only hashes of normalised addresses are stored',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => wk_reply( array( array( 'email' => ' Reader@Example.com ' ) ) );
		same( array( wk_hash( 'reader@example.com' ) => 1 ), tp_wk_subscribers() );
		lacks( '@', json_encode( array( $GLOBALS['WP']['options'], $GLOBALS['WP']['transients'] ) ) );
		same( 'fake-key', $GLOBALS['WP']['requests'][0][1]['headers']['AccessToken'] );
	}
);

test(
	'subscribers: reads the next page when a page is full, also from a wrapped response',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = function ( $url ) {
			$n     = str_ends_with( $url, 'offset=0' ) ? 1000 : 2;
			$start = 1000 === $n ? 0 : 1000;
			$rows  = array();
			for ( $i = $start; $i < $start + $n; $i++ ) {
				$rows[] = array( 'email' => "r$i@example.com" );
			}
			return wk_reply( array( 'items' => $rows ) );
		};
		same( 1002, count( tp_wk_subscribers() ) );
		same( 2, count( $GLOBALS['WP']['requests'] ) );
		contains( 'offset=1000', $GLOBALS['WP']['requests'][1][0] );
	}
);

test(
	'subscribers: a cached list is reused, and a forced read bypasses it',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => wk_reply( array( array( 'email' => 'a@example.com' ) ) );
		tp_wk_subscribers();
		tp_wk_subscribers();
		same( 1, count( $GLOBALS['WP']['requests'] ) );
		tp_wk_subscribers( true );
		same( 2, count( $GLOBALS['WP']['requests'] ) );
	}
);

test(
	'subscribers: a failure on a later page keeps the previous list, not a partial one',
	function () {
		wk_configure();
		update_option( 'tp_wk_subs_last', array( 'old' => 1 ) );
		$full                  = array_fill( 0, 1000, array( 'email' => 'a@example.com' ) );
		$GLOBALS['WP']['http'] = fn( $url ) => str_ends_with( $url, 'offset=0' ) ? wk_reply( $full ) : wk_reply( '', 500 );
		same( array( 'old' => 1 ), tp_wk_subscribers() );
		contains( 'HTTP 500', get_option( 'tp_wk_last_error' ) );
		same( array( 'old' => 1 ), get_option( 'tp_wk_subs_last' ) );
	}
);

test(
	'subscribers: a connection error with no previous list returns null',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => new WP_Error( 'http', 'timeout' );
		same( null, tp_wk_subscribers() );
	}
);

test(
	'subscribers: zero addresses counts as a failure, so nobody gets locked out',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => wk_reply( array() );
		same( null, tp_wk_subscribers() );
		contains( '0개', get_option( 'tp_wk_last_error' ) );
	}
);

test(
	'subscribers: no retry for one minute after a failure',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => wk_reply( '', 500 );
		tp_wk_subscribers();
		tp_wk_subscribers();
		same( 1, count( $GLOBALS['WP']['requests'] ) );
		$GLOBALS['WP']['clock'] += 61;
		tp_wk_subscribers();
		same( 2, count( $GLOBALS['WP']['requests'] ) );
	}
);

// ── 확인 API ──

function wk_verify( $email ) {
	return tp_wk_rest_verify( new WP_REST_Request( array( 'email' => $email ) ) );
}

test(
	'verify: rejects something that is not an email',
	function () {
		same( array( 'ok' => false, 'reason' => 'format' ), wk_verify( 'not-an-email' )->data );
	}
);

test(
	'verify: matches regardless of letter case, and says no for unknown addresses',
	function () {
		wk_configure();
		$GLOBALS['WP']['http'] = fn() => wk_reply( array( array( 'email' => 'reader@example.com' ) ) );
		same( array( 'ok' => true, 'mode' => 'checked' ), wk_verify( 'READER@example.com' )->data );
		same( array( 'ok' => false, 'mode' => 'checked' ), wk_verify( 'other@example.com' )->data );
	}
);

test(
	'verify: opens when the list cannot be read',
	function () {
		same( array( 'ok' => true, 'mode' => 'open' ), wk_verify( 'anyone@example.com' )->data );
	}
);

test(
	'verify: the 31st try from one address gets 429, other addresses are unaffected',
	function () {
		for ( $i = 0; $i < 30; $i++ ) {
			same( 200, wk_verify( 'a@example.com' )->status );
		}
		same( 429, wk_verify( 'a@example.com' )->status );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.2';
		same( 200, wk_verify( 'a@example.com' )->status );
	}
);

test(
	'verify: the limit clears after ten quiet minutes',
	function () {
		for ( $i = 0; $i < 31; $i++ ) {
			wk_verify( 'a@example.com' );
		}
		$GLOBALS['WP']['clock'] += 601;
		same( 200, wk_verify( 'a@example.com' )->status );
	}
);
