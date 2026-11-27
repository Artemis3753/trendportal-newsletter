<?php
/**
 * Plugin Name: TP Trending
 * Description: 홈 '요즘 뜨는 뉴스' 4칸에 들어갈 카드뉴스를 고른다. 1순위는 인스타 저장·좋아요 1,000+ 태그가 달린 최근 30일 글(최신순), 모자라면 최근 7일 Jetpack 조회수 상위 글로 채운다. 인터뷰·주간 총정리는 넣지 않는다. 이 플러그인을 끄면 홈은 템플릿에 적힌 기본 조건(1,000+ 태그 최신 4편)으로 돌아간다.
 * Version: 1.0.0
 * Author: Trendportal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 11/27 사용자 결정(홈 리뉴얼 A9~A10):
 * - 선정 = C안(태그 + 조회수 보충). 기간 = 태그 글은 발행 30일 이내, 조회수는 최근 7일.
 *   기간을 안 두면 1,000+ 태그 글이 이미 4편을 넘어서 조회수 보충이 영영 안 쓰이고, '요즘'과도 안 맞는다.
 * - 같은 날 사용자 추가 지시: 인터뷰는 넣지 않는다(카드뉴스만).
 *
 * 방식: 홈 템플릿의 그 목록(Query Loop, queryId 43)이 글을 찾기 직전에 "이 4편을 이 순서로"를 끼워 넣는다.
 * 숨은 태그를 매일 달고 떼는 방식도 있었지만, 글 데이터에 흔적이 남고 태그 목록 페이지가 하나 더 생겨서 이쪽을 골랐다.
 */

const TP_TR_QUERY_ID     = 43;          // 홈 템플릿 '요즘 뜨는 뉴스' Query Loop 번호
const TP_TR_COUNT        = 4;           // 2×2 모자이크
const TP_TR_TAG_SLUGS    = array( 'tp1000', 'tplike1000' );
const TP_TR_TAG_DAYS     = 30;
const TP_TR_VIEW_DAYS    = 7;
const TP_TR_EXCLUDE_CAT  = 'interview'; // 인터뷰 카테고리
const TP_TR_EXCLUDE_TAG  = 'weekly';    // 주간 총정리 태그
const TP_TR_CACHE_KEY    = 'tp_trending_ids';

/**
 * 고른 글 번호 4개(순서대로)와, 어디서 몇 편 왔는지 기록.
 * 조회수는 사이트 밖(WordPress.com 통계)에서 받아 와서 매번 부르면 홈이 느려진다 → 하루 저장해 둔다.
 * 글을 고치거나 태그를 바꾸면 그때 바로 지운다(아래 훅) — 1,000+ 태그를 새로 단 글이 하루 기다리지 않게.
 */
function tp_tr_pick() {
	$cached = get_transient( TP_TR_CACHE_KEY );
	if ( is_array( $cached ) && isset( $cached['ids'] ) ) {
		return $cached;
	}

	$exclude_cat = get_category_by_slug( TP_TR_EXCLUDE_CAT );
	$exclude_tag = get_term_by( 'slug', TP_TR_EXCLUDE_TAG, 'post_tag' );
	$base        = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'fields'              => 'ids',
		'category__not_in'    => $exclude_cat ? array( $exclude_cat->term_id ) : array(),
		'tag__not_in'         => $exclude_tag ? array( $exclude_tag->term_id ) : array(),
	);

	// 1순위: 1,000+ 태그(저장 또는 좋아요) + 최근 30일, 최신순
	$ids = get_posts(
		$base + array(
			'posts_per_page' => TP_TR_COUNT,
			'tax_query'      => array(
				array(
					'taxonomy' => 'post_tag',
					'field'    => 'slug',
					'terms'    => TP_TR_TAG_SLUGS,
				),
			),
			'date_query'     => array( array( 'after' => TP_TR_TAG_DAYS . ' days ago', 'inclusive' => true ) ),
		)
	);
	$from_tags = count( $ids );

	// 2순위: 최근 7일 조회수 상위(카드뉴스만, 이미 고른 글 제외)
	$from_views = 0;
	if ( count( $ids ) < TP_TR_COUNT ) {
		foreach ( tp_tr_top_viewed() as $post_id ) {
			if ( count( $ids ) >= TP_TR_COUNT ) {
				break;
			}
			if ( in_array( $post_id, $ids, true ) ) {
				continue;
			}
			// 조회수 목록엔 페이지·인터뷰·총정리도 섞여 온다 → 위와 같은 조건으로 한 번 더 거른다
			$ok = get_posts( $base + array( 'post__in' => array( $post_id ), 'posts_per_page' => 1 ) );
			if ( $ok ) {
				$ids[] = $post_id;
				$from_views++;
			}
		}
	}

	// 3순위(빈칸 방지): 통계를 못 읽었거나 새 글이 적을 때는 기간 없이 1,000+ 태그 최신 글로 마저 채운다
	$from_fallback = 0;
	if ( count( $ids ) < TP_TR_COUNT ) {
		$more = get_posts(
			$base + array(
				'posts_per_page' => TP_TR_COUNT,
				'post__not_in'   => $ids,
				'tax_query'      => array(
					array(
						'taxonomy' => 'post_tag',
						'field'    => 'slug',
						'terms'    => TP_TR_TAG_SLUGS,
					),
				),
			)
		);
		foreach ( $more as $post_id ) {
			if ( count( $ids ) >= TP_TR_COUNT ) {
				break;
			}
			$ids[] = $post_id;
			$from_fallback++;
		}
	}

	$result = array(
		'ids'  => array_map( 'intval', $ids ),
		'note' => sprintf( 'tags=%d views=%d fallback=%d', $from_tags, $from_views, $from_fallback ),
	);
	set_transient( TP_TR_CACHE_KEY, $result, DAY_IN_SECONDS );
	return $result;
}

/**
 * 최근 7일 조회수 순 글 번호. 못 읽으면 빈 배열.
 * TP View Count와 같은 Jetpack 통계(WPCOM_Stats)를 쓴다. 응답 모양이 '요약'과 '날짜별' 두 가지라 둘 다 받는다.
 */
function tp_tr_top_viewed() {
	if ( ! class_exists( '\Automattic\Jetpack\Stats\WPCOM_Stats' ) ) {
		return array();
	}
	$data = ( new \Automattic\Jetpack\Stats\WPCOM_Stats() )->get_top_posts(
		array(
			'period'    => 'day',
			'num'       => TP_TR_VIEW_DAYS,
			'max'       => 30,
			'summarize' => 1,
		)
	);
	if ( ! is_array( $data ) ) {
		return array();
	}

	$views = array(); // 글 번호 => 7일 합계
	$lists = array();
	if ( isset( $data['summary']['postviews'] ) ) {
		$lists[] = $data['summary']['postviews'];
	} elseif ( isset( $data['days'] ) && is_array( $data['days'] ) ) {
		foreach ( $data['days'] as $day ) {
			if ( isset( $day['postviews'] ) ) {
				$lists[] = $day['postviews'];
			}
		}
	}
	foreach ( $lists as $list ) {
		foreach ( (array) $list as $row ) {
			$id = isset( $row['id'] ) ? (int) $row['id'] : 0;
			if ( $id > 0 ) {
				$views[ $id ] = ( $views[ $id ] ?? 0 ) + (int) ( $row['views'] ?? 0 );
			}
		}
	}
	arsort( $views );
	return array_keys( $views );
}

// 홈의 그 목록에만: 고른 4편을 고른 순서대로
add_filter(
	'query_loop_block_query_vars',
	function ( $query, $block ) {
		if ( ! is_front_page() || (int) ( $block->context['queryId'] ?? 0 ) !== TP_TR_QUERY_ID ) {
			return $query;
		}
		$pick = tp_tr_pick();
		if ( empty( $pick['ids'] ) ) {
			return $query; // 아무것도 못 골랐으면 템플릿 기본 조건 그대로
		}
		$query['post__in']       = $pick['ids'];
		$query['orderby']        = 'post__in';
		$query['posts_per_page'] = TP_TR_COUNT;
		unset( $query['tax_query'], $query['date_query'], $query['offset'] );
		return $query;
	},
	10,
	2
);

// 확인용: 홈 소스 맨 아래에 어디서 몇 편 왔는지 남긴다(화면엔 안 보임)
add_action(
	'wp_footer',
	function () {
		if ( is_front_page() ) {
			$pick = tp_tr_pick();
			echo "\n<!-- tp-trending: " . esc_html( implode( ',', $pick['ids'] ) . ' ' . $pick['note'] ) . " -->\n";
		}
	}
);

// 글을 고치거나 태그가 바뀌면 다시 고르게
add_action(
	'save_post_post',
	function () {
		delete_transient( TP_TR_CACHE_KEY );
	}
);
add_action(
	'set_object_terms',
	function ( $object_id, $terms, $tt_ids, $taxonomy ) {
		if ( 'post_tag' === $taxonomy || 'category' === $taxonomy ) {
			delete_transient( TP_TR_CACHE_KEY );
		}
	},
	10,
	4
);
