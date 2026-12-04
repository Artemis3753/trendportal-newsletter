<?php
/**
 * Plugin Name: TP Robots
 * Description: robots.txt에서 AI "검색" 봇(답변할 때 실시간으로 글을 읽어 가는 봇)과 Google-Extended(Gemini 앱 답변 근거)는 열고, 나머지 AI "학습" 봇 차단은 그대로 둔다. Jetpack·WordPress.com이 넣는 차단 목록에서 PerplexityBot·Google-Extended만 빼고 허용 규칙을 명시한다. 이 플러그인을 끄면 예전 robots.txt로 돌아간다.
 * Version: 1.2.0
 * Author: Trendportal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * 왜 이 플러그인이 필요한가 (2026-11-27)
 *
 * 마케터가 ChatGPT·Claude·Perplexity 같은 AI에 "협업할 인스타 매거진"을 물으면, AI는 그 자리에서
 * 웹을 검색해 답을 만든다. 이때 글을 읽어 가는 게 "검색 봇"이고, 모델을 만들 때 글을 모아 가는
 * "학습 봇"(GPTBot, ClaudeBot 등)과는 이름이 다르다.
 *
 * WordPress.com 사이트 설정의 AI 차단 옵션은 둘을 구분하지 않고 한 덩어리로 막는다. 그중
 * PerplexityBot은 Perplexity의 검색 봇이라서, 이걸 막으면 Perplexity 답변에 트렌드포털이 나올 수 없다.
 * 반대로 학습 봇까지 여는 건 성현 님 글을 AI 학습에 내줄지의 문제라 따로 정한다.
 *
 * 그래서 옵션 자체는 그대로 두고, robots.txt가 다 만들어진 맨 마지막(우선순위 PHP_INT_MAX)에
 * ① PerplexityBot 차단만 지우고 ② 검색 봇 허용 그룹을 덧붙인다.
 *
 * 1.1.0 (2026-11-27): Google-Extended도 연다. 이 토큰은 Gemini 학습과 "Gemini 앱이 답할 때 구글 검색 색인의
 * 글을 근거로 끌어오는 것"을 함께 제어한다. 막아 두면 Gemini 앱에서 트렌드포털 글이 근거로 쓰이기 어렵다.
 * 학습에도 쓰이게 되는 건 감수하기로 했다(사용자 결정). 구글 검색의 AI 개요(AI Overviews)는 이 토큰이 아니라
 * Googlebot이 정하므로, AI 개요 노출과는 상관없다.
 *
 * OAI-SearchBot·Claude-SearchBot 등은 원래 차단 목록에 없어서 이미 들어올 수 있었다.
 * 허용 규칙을 굳이 적는 건 "이 사이트는 검색 봇을 환영한다"는 의도를 파일에 남겨,
 * 나중에 차단 목록이 늘어나도 이 봇들은 열려 있게 하려는 것이다.
 */

/**
 * 차단 목록에서 빼낼 봇. 소문자로 비교한다(robots.txt의 봇 이름은 대소문자를 가리지 않는다).
 */
function tp_robots_unblock_agents() {
	return array( 'perplexitybot', 'google-extended' );
}

/**
 * 1.2.0 (2026-12-05): PerplexityBot은 따로 그룹을 만들어 제보 게시판의 쿼리 주소(/report/?...)만 막는다.
 * 11/28·12/4 두 번, PerplexityBot이 5~10분 사이에 /report/를 수백~천 번 요청했다. KBoard 게시판은 글 보기·목록 넘김·
 * 검색이 전부 /report/?mod=...&uid=... 같은 쿼리 주소라서 봇이 끝없이 새 주소를 만나고, 그 몰림이
 * WordPress.com 플랫폼 속도 제한(429)에 걸렸다. 게시판 첫 화면(/report/)은 그대로 열어 두어
 * Perplexity가 "제보를 받는 곳"이라는 건 계속 알 수 있게 했다(사용자 결정 12/5).
 * robots.txt에서 ?는 와일드카드가 아니라 글자 그대로라서, "/report/?"는 /report/ 뒤에 쿼리가 붙은 주소만 뜻한다.
 */

/**
 * 허용을 명시할 AI 검색 봇. 모두 "질문을 받은 그 순간" 글을 읽어 가는 봇이다.
 */
function tp_robots_search_agents() {
	return array(
		'OAI-SearchBot',    // ChatGPT 검색 색인
		'ChatGPT-User',     // ChatGPT가 대화 중 링크를 직접 열 때
		'Claude-SearchBot', // Claude 검색 색인
		'Claude-User',      // Claude가 대화 중 링크를 직접 열 때
		'Perplexity-User',  // Perplexity가 대화 중 링크를 직접 열 때
		'Google-Extended',  // 실제 방문 봇은 아니고 Gemini 앱 근거·학습 사용 허락 표시(1.1.0)
	);
}

/**
 * robots.txt 본문에서 지정한 봇의 차단 그룹을 지운다.
 *
 * robots.txt는 빈 줄로 나뉜 "그룹"의 모음이고, 그룹은 User-agent 줄(하나 이상) + 규칙 줄로 이뤄진다.
 * 한 그룹에 여러 봇이 같이 묶여 있을 수도 있어서, 그룹을 통째로 지우지 않고
 * 해당 User-agent 줄만 뺀 뒤 봇이 하나도 안 남은 그룹만 버린다.
 */
function tp_robots_strip_agents( $output, $agents ) {
	$groups = preg_split( '/\n\s*\n/', $output );
	$kept   = array();

	foreach ( $groups as $group ) {
		$lines     = explode( "\n", $group );
		$had_agent = false;
		$left      = array();
		$agent_cnt = 0;

		foreach ( $lines as $line ) {
			if ( preg_match( '/^\s*user-agent\s*:\s*(.+?)\s*$/i', $line, $m ) ) {
				$had_agent = true;
				if ( in_array( strtolower( $m[1] ), $agents, true ) ) {
					continue; // 이 봇의 줄만 뺀다
				}
				$agent_cnt++;
			}
			$left[] = $line;
		}

		// 봇 이름이 원래 있었는데 전부 빠졌다면, 남은 Disallow 줄이 주인 없는 규칙이 되므로 그룹째 버린다.
		if ( $had_agent && 0 === $agent_cnt ) {
			continue;
		}
		$kept[] = implode( "\n", $left );
	}

	return implode( "\n\n", $kept );
}

function tp_robots_filter( $output, $is_public ) {
	// 사이트가 "검색엔진에 비공개"로 설정돼 있으면 WordPress가 전부 막는 게 맞으니 손대지 않는다.
	if ( ! $is_public ) {
		return $output;
	}

	$output = tp_robots_strip_agents( $output, tp_robots_unblock_agents() );

	$block = "# AI search crawlers welcome (TP Robots)\n";
	foreach ( tp_robots_search_agents() as $agent ) {
		$block .= 'User-agent: ' . $agent . "\n";
	}
	// 기본 그룹(*)과 같은 관리자 화면 제외를 유지한다. 이 그룹이 생기면 해당 봇은 * 그룹을 안 읽기 때문이다.
	$block .= "Allow: /\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";

	// PerplexityBot은 위 그룹에 같이 넣지 않는다. 한 봇이 여러 그룹에 나오면 봇마다 합치거나 첫 그룹만 읽는 등
	// 해석이 갈려서, 게시판 차단 규칙이 무시될 수 있기 때문이다(1.2.0).
	$block .= "\n# PerplexityBot: welcome, except the report board's query pages (TP Robots 1.2.0)\n";
	$block .= "User-agent: PerplexityBot\n";
	$block .= "Allow: /\nDisallow: /report/?\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";

	return rtrim( $output ) . "\n\n" . $block;
}
add_filter( 'robots_txt', 'tp_robots_filter', PHP_INT_MAX, 2 );
