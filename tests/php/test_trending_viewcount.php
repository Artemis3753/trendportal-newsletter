<?php
/** 홈 '요즘 뜨는 뉴스' 고르기(trending)와 목록의 조회수 표시(view-count). */

require_once __DIR__ . '/../../plugins/tp-trending/tp-trending.php';
require_once __DIR__ . '/../../plugins/tp-view-count/tp-view-count.php';

/**
 * get_posts 가짜: 쿼리 모양으로 세 단계를 구분한다.
 * $tagged = 최근 1,000+ 태그 글, $eligible = 조회수 목록에서 조건을 통과하는 글, $older = 기간 없는 태그 글
 */
function tr_posts( $tagged, $eligible = array(), $older = array() ) {
	$GLOBALS['WP']['get_posts'] = function ( $args ) use ( $tagged, $eligible, $older ) {
		same( array( 11 ), $args['category__not_in'], 'interview excluded' );
		same( array( 22 ), $args['tag__not_in'], 'weekly excluded' );
		if ( isset( $args['date_query'] ) ) {
			same( '30 days ago', $args['date_query'][0]['after'] );
			return $tagged;
		}
		if ( isset( $args['post__not_in'] ) ) {
			return array_values( array_diff( $older, $args['post__not_in'] ) );
		}
		return array_values( array_intersect( $args['post__in'], $eligible ) );
	};
}

function tr_views( $rows ) {
	$GLOBALS['WP']['stats']['top'] = array( 'summary' => array( 'postviews' => $rows ) );
}

test(
	'trending: four tagged posts fill the slots by themselves',
	function () {
		tr_posts( array( 1, 2, 3, 4 ) );
		same( array( 'ids' => array( 1, 2, 3, 4 ), 'note' => 'tags=4 views=0 fallback=0' ), tp_tr_pick() );
	}
);

test(
	'trending: fills from views, skipping duplicates and excluded posts',
	function () {
		tr_posts( array( 1, 2 ), array( 1, 5, 6, 7 ) );
		tr_views(
			array(
				array( 'id' => 1, 'views' => 90 ),
				array( 'id' => 9, 'views' => 80 ), // 조건 밖(인터뷰 등)
				array( 'id' => 5, 'views' => 70 ),
				array( 'id' => 6, 'views' => 60 ),
				array( 'id' => 7, 'views' => 50 ),
			)
		);
		same( array( 'ids' => array( 1, 2, 5, 6 ), 'note' => 'tags=2 views=2 fallback=0' ), tp_tr_pick() );
	}
);

test(
	'trending: without stats, older tagged posts fill the gaps',
	function () {
		tr_posts( array( 1 ), array(), array( 1, 8, 9, 10, 11 ) );
		same( array( 'ids' => array( 1, 8, 9, 10 ), 'note' => 'tags=1 views=0 fallback=3' ), tp_tr_pick() );
	}
);

test(
	'trending: daily stats are added up per post and sorted',
	function () {
		$GLOBALS['WP']['stats']['top'] = array(
			'days' => array(
				'2026-10-11' => array( 'postviews' => array( array( 'id' => 1, 'views' => 5 ), array( 'id' => 2, 'views' => 8 ) ) ),
				'2026-10-12' => array( 'postviews' => array( array( 'id' => 1, 'views' => 5 ), array( 'id' => 0, 'views' => 99 ) ) ),
			),
		);
		same( array( 1, 2 ), tp_tr_top_viewed() );
	}
);

test(
	'trending: the pick is cached',
	function () {
		tr_posts( array( 1, 2, 3, 4 ) );
		tp_tr_pick();
		$GLOBALS['WP']['get_posts'] = null; // 다시 조회하면 오류가 난다
		same( array( 1, 2, 3, 4 ), tp_tr_pick()['ids'] );
	}
);

/** 플러그인이 등록한 날짜 블록 필터를 부른다 */
function vc_render( $post_id ) {
	$filter = $GLOBALS['FILTERS']['render_block_core/post-date'][0];
	return $filter( '<div><time>10월 12일</time></div>', array(), (object) array( 'context' => array( 'postId' => $post_id ) ) );
}

test(
	'view count: appends the number right after the date',
	function () {
		$GLOBALS['WP']['stats']['views'][201] = array( 'views' => 1234 );
		same( '<div><time>10월 12일</time><span class="tp-views"> · 조회 1,234</span></div>', vc_render( 201 ) );
	}
);

test(
	'view count: shows no number when stats cannot be read, and caches that too',
	function () {
		$out = vc_render( 202 );
		contains( 'tp-view-count: unavailable', $out );
		lacks( '조회', $out );
		vc_render( 202 );
		same( 1, $GLOBALS['WP']['stats']['calls'] );
	}
);

test(
	'view count: skips weekly posts and the date of the post being read',
	function () {
		$plain                                = '<div><time>10월 12일</time></div>';
		$GLOBALS['WP']['stats']['views'][203] = array( 'views' => 10 );

		$GLOBALS['WP']['tags'][203] = array( 'weekly' );
		same( $plain, vc_render( 203 ) );

		$GLOBALS['WP']['tags'][203]  = array();
		$GLOBALS['WP']['singular']   = true;
		$GLOBALS['WP']['queried_id'] = 203;
		same( $plain, vc_render( 203 ) );

		// 글 페이지 안의 다른 글 목록에는 붙는다
		$GLOBALS['WP']['queried_id'] = 999;
		contains( '조회 10', vc_render( 203 ) );
	}
);
