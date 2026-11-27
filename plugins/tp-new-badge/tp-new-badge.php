<?php
/**
 * Plugin Name: TP New Badge
 * Description: 홈의 글 카드 사진 왼쪽 위에 노란 NEW 딱지를 붙인다. 오늘·어제(한국 시간) 발행한 글이 대상이고, 종류(카드뉴스·인터뷰·주간 총정리)는 가리지 않는다. 저장·좋아요 1,000+ 딱지가 있는 글이면 NEW는 오른쪽 위로 간다. 끄면 딱지만 사라진다.
 * Version: 1.0.0
 * Author: Trendportal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 11/27 홈 리뉴얼 결정: NEW = 발행 2일 이내(오늘·어제), 노랑 #F2C94C 알약 + 검정 글자(5안 중 A).
 * 1,000+ 딱지와 같은 자리(사진 왼쪽 위)라 둘 다 붙는 글은 NEW를 오른쪽 위로(사용자 확정 ④).
 *
 * 왜 서버가 아니라 브라우저에서 판정하나: WordPress.com은 홈 화면을 캐시해 두고 여러 방문자에게 같은 HTML을 준다.
 * 서버가 "오늘 글이면 NEW"를 HTML에 박으면, 캐시가 남아 있는 동안 날짜가 바뀌어도 딱지가 그대로 남는다.
 * 그래서 서버는 발행일만 카드에 적어 두고(class), 날짜 비교는 방문자 브라우저가 그 순간의 한국 날짜로 한다.
 */

// 홈의 글 카드(Query Loop 안의 <li class="wp-block-post …">)에 발행일을 'tp-pub-20261127' 꼴로 적는다
add_filter(
	'post_class',
	function ( $classes, $class, $post_id ) {
		if ( is_front_page() && ! is_admin() ) {
			$classes[] = 'tp-pub-' . get_the_date( 'Ymd', $post_id ); // 사이트 시간대(Asia/Seoul) 기준 날짜
		}
		return $classes;
	},
	10,
	3
);

function tp_nb_head() {
	if ( ! is_front_page() ) {
		return;
	}
	?>
<style id="tp-new-badge">
.wp-block-post-featured-image:has(> .tp-new-badge) { position: relative; }
.tp-new-badge { position: absolute; top: 10px; left: 10px; z-index: 2; padding: 4px 9px 3px; border-radius: 999px; background: #F2C94C; color: #111; box-shadow: 0 0 0 1px rgba(0,0,0,.18), 0 1px 4px rgba(0,0,0,.25); font-size: 11px; font-weight: 800; line-height: 1.2; letter-spacing: .08em; pointer-events: none; }
.tp-new-badge.is-right { left: auto; right: 10px; }
</style>
	<?php
}
add_action( 'wp_head', 'tp_nb_head' );

function tp_nb_footer() {
	if ( ! is_front_page() ) {
		return;
	}
	?>
<script id="tp-new-badge-js">
(function () {
	// 지금 한국 날짜(YYYYMMDD)와 어제 날짜. 방문자 컴퓨터 시간대와 상관없이 UTC+9로 계산한다
	function kst(offsetDays) {
		return new Date(Date.now() + 9 * 3600e3 - offsetDays * 86400e3).toISOString().slice(0, 10).replace(/-/g, '');
	}
	var yesterday = kst(1);
	document.querySelectorAll('.wp-block-post[class*="tp-pub-"]').forEach(function (card) {
		var m = card.className.match(/\btp-pub-(\d{8})\b/);
		if (!m || m[1] < yesterday) return; // 오늘·어제가 아니면 그냥 둔다(문자열 비교 = 날짜 비교)
		var fig = card.querySelector('.wp-block-post-featured-image');
		if (!fig || fig.querySelector('.tp-new-badge')) return;
		var b = document.createElement('span');
		b.className = 'tp-new-badge';
		// 1,000+ 딱지(사진 왼쪽 위)와 겹치지 않게
		if (card.classList.contains('tag-tp1000') || card.classList.contains('tag-tplike1000')) b.className += ' is-right';
		b.textContent = 'NEW';
		fig.appendChild(b);
	});
})();
</script>
	<?php
}
add_action( 'wp_footer', 'tp_nb_footer' );
