<?php
/** Jetpack 통계 클래스의 가짜. 답은 $GLOBALS['WP']['stats']에서 꺼낸다. */

namespace Automattic\Jetpack\Stats;

class WPCOM_Stats {
	public function get_top_posts( $args ) {
		return $GLOBALS['WP']['stats']['top'] ?? null;
	}
	public function get_post_views( $post_id ) {
		$GLOBALS['WP']['stats']['calls'] = ( $GLOBALS['WP']['stats']['calls'] ?? 0 ) + 1;
		return $GLOBALS['WP']['stats']['views'][ $post_id ] ?? null;
	}
}
