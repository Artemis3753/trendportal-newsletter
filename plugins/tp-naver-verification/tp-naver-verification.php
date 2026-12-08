<?php
/**
 * Plugin Name: TP Naver Verification
 * Description: 네이버 서치어드바이저 사이트 소유확인용 메타 태그와 운영 주체(연관 채널·협업 문의 창구) 마크업을 <head>에 넣고, 홈의 WebSite 구조화 데이터에 영문 이름(alternateName)을 더한다. 홈의 헤더 로고를 H1 제목으로 만들고, 카테고리 목록의 머리글을 그 카테고리 이름의 H1으로 바꾼다.
 * Version: 1.6.0
 * Author: Trendportal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress.com은 사이트 루트에 인증 파일을 올릴 수 없고, Jetpack 인증 메뉴에도 네이버 칸이 없어서
 * 메타 태그 방식을 플러그인으로 넣는다.
 *
 * 네이버는 소유확인 뒤에도 이 태그가 남아 있어야 소유 연장이 되므로, 확인이 끝나도 플러그인을 끄지 않는다.
 * 이 값은 비밀이 아니다(모든 방문자에게 HTML로 보이는 공개 값).
 */
function tp_naver_verification_meta() {
	echo '<meta name="naver-site-verification" content="aad5dd92518f183966289a82c544d21f2dd7b269" />' . "\n";
}
add_action( 'wp_head', 'tp_naver_verification_meta', 1 );

/**
 * 운영 주체(Organization) 구조화 데이터. 원래는 네이버 "연관 채널" 가이드에 따라 홈에서만 내보냈다.
 *
 * 1.4.0 (2026-11-29, GEO): 모든 페이지로 넓히고 연락 창구를 더한다.
 * - Jetpack은 글의 publisher를 "#organization"이라는 번호(@id)로만 가리키는데, 그 번호의 내용은 홈에만 있었다.
 *   검색엔진은 페이지를 한 장씩 읽으므로, 글만 읽은 쪽은 발행처 이름도 계정도 알 수 없었다.
 * - 광고·협업 문의 메일은 /contact/ 본문에 이미 공개된 값이다. 화면에 없는 사실은 여기에 넣지 않는다
 *   (팔로워 수 같은 숫자는 시간이 지나면 틀린 값이 되므로 넣지 않는다).
 *
 * 홈에는 Jetpack의 Organization이 따로 있지만 같은 @id라서 "두 번째 회사"가 아니라
 * "같은 회사의 추가 정보"로 합쳐 읽힌다. 설명·로고는 홈에서 Jetpack이 내므로 나머지 페이지에서만 더한다.
 */
function tp_naver_channel_jsonld() {
	// 404와 검색 결과 페이지는 색인 대상이 아니라서 뺀다
	if ( is_404() || is_search() ) {
		return;
	}

	$data = array(
		'@context'      => 'https://schema.org',
		'@type'         => 'Organization',
		'@id'           => 'https://trendportal.kr/#organization',
		'name'          => '트렌드포털',
		'alternateName' => 'TRENDPORTAL',
		'url'           => 'https://trendportal.kr/',
		'email'         => 'contact@trendportal.kr',
		'contactPoint'  => array(
			'@type'             => 'ContactPoint',
			'contactType'       => '광고·협업 문의',
			'email'             => 'contact@trendportal.kr',
			'url'               => 'https://trendportal.kr/contact/',
			'availableLanguage' => 'ko',
		),
		'sameAs'        => array(
			'https://www.instagram.com/trend__portal/',
			'https://blog.naver.com/trendportal',
		),
	);

	if ( ! is_front_page() ) {
		// 홈의 검색 설명과 같은 문장을 쓴다. 설정에서 바꾸면 여기도 따라 바뀐다
		$description = trim( (string) get_option( 'advanced_seo_front_page_description', '' ) );
		if ( '' !== $description ) {
			$data['description'] = $description;
		}
		$logo = get_site_icon_url( 512 );
		if ( $logo ) {
			$data['logo'] = $logo;
		}
	}

	// 한글·슬래시를 \u 이스케이프 없이 그대로 내보내야 사람이 HTML을 열어 봐도 읽힌다.
	// 설정값이 섞이므로 "<"는 이스케이프해서 "</script>"로 블록이 끊기지 않게 한다.
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n";
}
add_action( 'wp_head', 'tp_naver_channel_jsonld' );

/*
 * 사이트 이름 (1.3.0, 2026-10-15)
 *
 * 구글·네이버가 검색 결과의 사이트 이름 자리에 "트렌드포털" 대신 도메인을 띄운다.
 * 구글 안내는 ① 홈의 이름 신호를 일치시키고 ② WebSite 구조화 데이터에 alternateName을 더하라는 것.
 *
 * ① 1.2.0에서 og:site_name을 "TRENDPORTAL 트렌드포털"로 덮어썼는데, 그러면 WebSite 이름·<title>의
 *    "트렌드포털"과 어긋난다. 덮어쓰던 필터를 지워 Jetpack 기본값(사이트 제목 "트렌드포털")으로 돌린다.
 * ② 헤더 로고 글자는 "TRENDPORTAL"이라, 이것을 같은 사이트의 다른 이름으로 알린다.
 *    구글은 WebSite 블록을 하나 더 만들지 말고 기존 것 안에 넣으라고 하는데, Jetpack의 WebSite 노드에는
 *    값을 바꿀 필터가 없다(Jetpack 16.3.1 jetpack-seo 패키지 Website_Schema_Node 확인).
 *    그래서 홈에서만 Jetpack이 wp_head 우선순위 5에 내보내는 출력을 4~6 사이에서 받아,
 *    @graph 안의 WebSite 노드에 alternateName만 넣고 그대로 다시 내보낸다.
 *    모양이 예상과 다르면(파싱 실패, @graph 없음, WebSite 없음) 받은 출력을 손대지 않고 내보낸다.
 */
function tp_site_name_capture_start() {
	if ( is_front_page() ) {
		ob_start();
	}
}
add_action( 'wp_head', 'tp_site_name_capture_start', 4 );

function tp_site_name_capture_end() {
	if ( ! is_front_page() ) {
		return;
	}
	$html = ob_get_clean();
	if ( false === $html ) {
		return;
	}
	echo preg_replace_callback( '#<script type="application/ld\+json">(.*?)</script>#s', 'tp_site_name_add_alternate', $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Jetpack이 만든 출력을 그대로 돌려준다
}
add_action( 'wp_head', 'tp_site_name_capture_end', 6 );

function tp_site_name_add_alternate( $match ) {
	$doc = json_decode( $match[1], true );
	if ( ! is_array( $doc ) || empty( $doc['@graph'] ) || ! is_array( $doc['@graph'] ) ) {
		return $match[0];
	}
	$changed = false;
	foreach ( $doc['@graph'] as $i => $node ) {
		if ( is_array( $node ) && 'WebSite' === ( $node['@type'] ?? '' ) && empty( $node['alternateName'] ) ) {
			$doc['@graph'][ $i ]['alternateName'] = 'TRENDPORTAL';
			$changed = true;
		}
	}
	if ( ! $changed ) {
		return $match[0];
	}
	// Jetpack과 같은 방식으로 인코딩한다: 한글은 그대로, 슬래시는 이스케이프("</script>"로 블록이 끊기지 않게)
	return '<script type="application/ld+json">' . wp_json_encode( $doc, JSON_UNESCAPED_UNICODE ) . '</script>';
}

/*
 * 홈의 H1 (1.5.0, 2026-11-30)
 *
 * 홈에는 H2(칸 제목)·H3(글 제목)만 있고 페이지 전체의 제목인 H1이 없었다.
 * 안 보이는 H1을 따로 숨겨 넣는 대신, 이미 화면에 보이는 로고를 홈에서만 H1으로 감싼다.
 * 글·페이지는 자기 제목이 H1이므로 거기까지 바꾸면 H1이 두 개가 된다 → 홈 첫 화면에서만.
 *
 * h1에 display:contents를 주면 상자가 사라져 로고가 원래 자리(헤더 flex의 첫 칸)를 그대로 차지한다.
 * 테마의 h1 글자 설정(굵기·크기·줄 높이)이 로고로 내려오지 않게 font 등은 부모 값으로 되돌린다.
 * 로고 그림에는 화면 글자(TRENDPORTAL)에 없는 한글 이름을 대체 텍스트로 넣어, H1이 두 이름을 함께 갖게 한다.
 */
function tp_home_logo_h1( $html, $block ) {
	if ( ! is_front_page() || is_paged() || 'header' !== ( $block['attrs']['slug'] ?? '' ) || false !== stripos( $html, '<h1' ) ) {
		return $html;
	}
	$out = preg_replace_callback(
		'#<a class="tp-logo"[^>]*>.*?</a>#s',
		function ( $m ) {
			$logo = preg_replace( '/(<img\b[^>]*?)\salt=""/', '$1 alt="트렌드포털"', $m[0], 1 );
			return '<h1 style="display:contents;font:inherit;letter-spacing:inherit;color:inherit">' . $logo . '</h1>';
		},
		$html,
		1
	);
	return null === $out ? $html : $out; // 정규식 오류면 헤더를 그대로 둔다
}
add_filter( 'render_block_core/template-part', 'tp_home_logo_h1', 10, 2 );

/*
 * 카테고리 목록의 H1 (1.6.0, 2026-12-09)
 *
 * 카테고리 목록(브랜드·트렌드·인터뷰 등)은 H1이 없었고, 머리글이 어느 카테고리에서나 "뉴스"였다.
 * 머리글은 목록 공용 템플릿 파트(tp-list-top)에 글자로 박혀 있어서, 템플릿은 두고
 * 카테고리 목록에서만 "그 카테고리 이름의 H1"으로 바꿔 내보낸다. 검색 결과 등 다른 목록은 그대로다.
 * 클래스를 그대로 옮기면 모양이 H2 때와 같다(2026-12-09 브라우저에서 계산된 스타일 비교).
 */
function tp_category_heading_h1( $html, $block ) {
	if ( ! is_category() || 'tp-list-top' !== ( $block['attrs']['slug'] ?? '' ) ) {
		return $html;
	}
	$name = single_cat_title( '', false );
	if ( ! $name ) {
		return $html;
	}
	$out = preg_replace_callback(
		'#<h2( class="wp-block-heading[^"]*")>.*?</h2>#s',
		function ( $m ) use ( $name ) {
			return '<h1' . $m[1] . '>' . esc_html( $name ) . '</h1>';
		},
		$html,
		1
	);
	return null === $out ? $html : $out; // 정규식 오류면 머리글을 그대로 둔다
}
add_filter( 'render_block_core/template-part', 'tp_category_heading_h1', 10, 2 );
