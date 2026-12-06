<?php
/**
 * Plugin Name: TP Header Scroll
 * Description: 유리 헤더를 아래로 스크롤하면 숨기고, 위로 스크롤하면 다시 보여 준다(아이폰 사파리 주소창처럼). 숨김 모양은 추가 CSS의 .tp-hdr-hidden이 맡는다. 폰 메뉴(☰ → 소개·광고·협업 문의)는 버튼으로 열고, 바깥을 누르거나 Esc로 닫는다. 카테고리 탭 가운데 지금 보고 있는 목록에 aria-current를 붙인다.
 * Version: 1.3.0
 * Author: Trendportal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 10/12 사용자 결정(B안): 헤더가 화면을 계속 따라오면 읽는 자리를 가려서, 내릴 때는 비켜 주고 올릴 때만 나타나게 한다.
 * 스크롤 방향은 CSS만으로 알 수 없어 스크립트가 필요하다. 클래스만 붙였다 떼고, 움직임과 위치는 CSS가 정한다.
 */
function tp_hs_footer() {
	?>
<script id="tp-header-scroll">
(function () {
	var header = document.querySelector('.wp-site-blocks > header.wp-block-template-part');
	if (!header) return;
	var TOP_ZONE = 80; // 맨 위 근처에서는 항상 보인다
	var NUDGE = 4;     // 손가락 떨림 정도의 작은 움직임은 무시한다
	var last = window.scrollY;
	var ticking = false;
	function update() {
		var y = window.scrollY;
		// 폰 메뉴가 열려 있으면 숨기지 않는다(메뉴가 헤더 안에 있다)
		var menuOpen = header.querySelector('.wp-block-navigation__responsive-container.is-menu-open, .tp-menu-panel.is-open');
		if (menuOpen || y < TOP_ZONE) {
			header.classList.remove('tp-hdr-hidden');
		} else if (y > last + NUDGE) {
			header.classList.add('tp-hdr-hidden');
		} else if (y < last - NUDGE) {
			header.classList.remove('tp-hdr-hidden');
		}
		last = y;
		ticking = false;
	}
	window.addEventListener('scroll', function () {
		if (!ticking) {
			ticking = true;
			window.requestAnimationFrame(update);
		}
	}, { passive: true });
	// 키보드로 헤더 안 링크에 들어오면 다시 보여 준다
	header.addEventListener('focusin', function () {
		header.classList.remove('tp-hdr-hidden');
	});

	/*
	 * 폰 메뉴(☰, 2026-12-06). 헤더 HTML에 버튼·패널·막이 이미 들어 있고(모양은 추가 CSS의 폰 구간),
	 * 여기서는 열림 상태만 다룬다. 열림/닫힘은 setOpen 한 곳으로만 바꿔서 버튼·패널·막·스크롤 잠금이 어긋나지 않게 한다.
	 * 상태의 원본은 버튼의 aria-expanded이고, 클래스(.is-open)는 거기에 맞춰 따라온다.
	 * 아래의 옛 navigation 메뉴 코드는 이 요소가 없으면 return 하므로, 그보다 먼저 두어야 이 코드가 건너뛰어지지 않는다.
	 */
	var btn = header.querySelector('.tp-menu-btn');
	var panel = header.querySelector('.tp-menu-panel');
	var scrim = header.querySelector('.tp-menu-scrim');
	if (btn && panel && scrim) {
		var root = document.documentElement;
		var setOpen = function (open) {
			btn.setAttribute('aria-expanded', String(open));
			btn.setAttribute('aria-label', open ? '메뉴 닫기' : '메뉴 열기');
			panel.classList.toggle('is-open', open);
			scrim.classList.toggle('is-open', open);
			root.classList.toggle('tp-menu-lock', open); // 열린 동안 페이지가 뒤에서 움직이지 않게 잠근다
		};
		var isOpen = function () { return btn.getAttribute('aria-expanded') === 'true'; };
		btn.addEventListener('click', function () { setOpen(!isOpen()); });
		scrim.addEventListener('click', function () { setOpen(false); });
		document.addEventListener('keydown', function (e) {
			// 닫고 나서 포커스를 버튼으로 돌려준다(안 돌려주면 키보드 사용자가 자리를 잃는다)
			if (e.key === 'Escape' && isOpen()) { setOpen(false); btn.focus(); }
		});
		// 메뉴를 연 채 화면을 가로로 돌려 700px을 넘으면 버튼이 사라지므로, 잠금이 남지 않게 닫는다
		window.matchMedia('(min-width: 701px)').addEventListener('change', function (e) {
			if (e.matches && isOpen()) setOpen(false);
		});
	}

	/*
	 * 폰 메뉴(드롭다운 카드). 로그인 상태 600px 이하에서는 관리 막대(46px)가 스크롤과 함께 사라져서,
	 * 헤더 위치가 맨 위일 때 46px·스크롤 뒤 0px로 바뀐다. CSS만으로는 지금 어느 쪽인지 알 수 없으니
	 * 메뉴를 여는 순간 헤더 위치를 재서 --tp-menu-top으로 넘긴다(✕·카드·어두운 막이 이 값을 쓴다).
	 * 메뉴가 열려 있는 동안은 페이지 스크롤이 잠기므로 여는 순간 한 번만 재면 된다.
	 */
	var menu = header.querySelector('.wp-block-navigation__responsive-container');
	var openBtn = header.querySelector('.wp-block-navigation__responsive-container-open');
	if (!menu || !openBtn) return;
	openBtn.addEventListener('click', function () {
		// 헤더가 숨김·등장 애니메이션 중이면 transform만큼 밀려 있으니, 그 양을 빼서 원래 자리를 잰다
		var shift = new DOMMatrix(getComputedStyle(header).transform).m42;
		header.style.setProperty('--tp-menu-top', Math.round(header.getBoundingClientRect().top - shift) + 'px');
	});
	// 카드 바깥(어두운 곳·헤더 띠)을 누르면 ✕를 누른 것처럼 닫는다. 직접 닫지 않고 ✕를 누르는 건
	// 워드프레스 메뉴 스크립트가 열림 상태·포커스·스크롤 잠금을 함께 정리하게 하려는 것이다.
	menu.addEventListener('click', function (e) {
		if (!menu.classList.contains('is-menu-open')) return;
		if (e.target.closest('.wp-block-navigation__responsive-container-content, .wp-block-navigation__responsive-container-close')) return;
		var closeBtn = menu.querySelector('.wp-block-navigation__responsive-container-close');
		if (closeBtn) closeBtn.click();
	});
})();
</script>
	<?php
}
add_action( 'wp_footer', 'tp_hs_footer' );

/*
 * 현재 탭 표시 (1.2.0, 2026-11-30)
 *
 * 헤더는 모든 페이지가 같이 쓰는 고정 HTML이라 어느 탭에 들어와 있는지 스스로 알 수 없다.
 * body 클래스로 CSS만 칠하면 눈에는 보여도 화면 낭독기에는 전해지지 않으므로, 서버에서 aria-current를 붙이고
 * 색은 추가 CSS의 .tp-cats a[aria-current]가 맡는다.
 * 주소를 목록 주소와 비교하므로 탭을 더하거나 빼도 여기는 고칠 것이 없다.
 */
function tp_hs_current_tab( $html, $block ) {
	if ( 'header' !== ( $block['attrs']['slug'] ?? '' ) || ! ( is_category() || is_tag() ) ) {
		return $html;
	}
	$link = get_term_link( get_queried_object() );
	if ( is_wp_error( $link ) ) {
		return $html;
	}
	$href  = 'href="' . wp_make_link_relative( $link ) . '"';
	$value = is_paged() ? 'true' : 'page'; // 2쪽부터는 탭 링크(1쪽)와 지금 주소가 달라서 "page"가 아니다
	$out   = preg_replace_callback(
		'#<nav class="tp-wrap tp-cats".*?</nav>#s',
		function ( $m ) use ( $href, $value ) {
			return str_replace( $href, $href . ' aria-current="' . $value . '"', $m[0] );
		},
		$html,
		1
	);
	return null === $out ? $html : $out; // 정규식 오류면 헤더를 그대로 둔다
}
add_filter( 'render_block_core/template-part', 'tp_hs_current_tab', 10, 2 );
