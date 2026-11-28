<?php
/*
 * 홈 '독자 제보' 띠 (1.4.0 공지 줄 / 1.6.0 카드 격자 / 1.8.0 홈 리뉴얼 A10, 11/27)
 * - 맨 위: 공지 줄 — 공지글 중 가장 최근 것 하나(확성기 + 파란 '공지' 알약 + 제목)
 * - PC·태블릿: 정사각 사진 6장. 제보 사진은 세로·정사각이 섞여 있어 칸에 맞춰 자르면 위아래가 크게 잘린다(사용자 지적)
 *   → 사진은 통째로 넣고(contain), 남는 여백엔 같은 사진을 흐리게 깔아 빈칸처럼 안 보이게 한다
 * - 폰: 사진 대신 게시판형 글 목록 5줄(성현 님 피드백 — 사진 위주면 카드뉴스 격자와 헷갈림, 사용자 R2 선택)
 * 어느 쪽을 보일지는 home.css가 화면 폭으로 정한다. 마크업은 둘 다 내보낸다(서버는 화면 폭을 모르고, WordPress.com 캐시도 한 벌이라)
 * KBoard 최신글 목록은 공지와 일반 글을 섞어 최신순으로 넘겨준다. 그래서 공지가 제보 자리를 차지하지 않게 여기서 나눈다.
 */
$tp_report_limit = 6;
$tp_notice = null;
$tp_reports = array();
while($content = $list->hasNext()){
	if($content->notice){
		if(!$tp_notice) $tp_notice = $content;
	}
	else if(count($tp_reports) < $tp_report_limit){
		$tp_reports[] = $content;
	}
	if($tp_notice && count($tp_reports) >= $tp_report_limit) break;
}
// 이 출력은 홈과 홈 아닌 곳(임시 확인용 페이지 등) 어디서든 같은 모양이어야 해서 CSS를 여기서 직접 부른다.
// 본문 중간에서 부른 스타일은 WordPress가 페이지 아래쪽에 찍어 준다.
wp_enqueue_style('tp-kboard-home');
// 홈 템플릿이 이 출력에 자동 줄바꿈(wpautop)을 걸어서 줄마다 <br>·<p>가 끼어든다 → 다 그린 뒤 줄바꿈을 접어서 내보낸다(맨 아래)
ob_start();
?>
<div id="kboard-default-latest">
	<?php if($tp_notice):?>
	<a class="tp-latest-notice" href="<?php echo $url->getDocumentURLWithUID($tp_notice->uid)?>">
		<span class="tp-latest-slot"><img src="<?php echo esc_url("{$skin_path}/images/notice-megaphone.png")?>" alt="" width="28" height="28"></span>
		<span class="tp-latest-notice-title"><span class="tp-latest-pill is-notice">공지</span><?php echo $tp_notice->title?></span>
	</a>
	<?php endif?>

	<?php if($tp_reports):?>
	<div class="tp-latest-grid">
		<?php foreach($tp_reports as $tp_report):?>
		<?php $tp_thumb = $tp_report->secret ? '' : tp_kboard_thumb($tp_report, 400)?>
		<a class="tp-latest-card" href="<?php echo $url->getDocumentURLWithUID($tp_report->uid)?>">
			<span class="tp-latest-card-thumb<?php if(!$tp_thumb):?> is-empty<?php endif?><?php if($tp_report->secret):?> is-secret<?php endif?>">
				<?php if($tp_report->isNew()):?><span class="tp-pill is-new">NEW</span><?php endif?>
				<?php if($tp_thumb):?><span class="tp-latest-card-blur" style="background-image:url('<?php echo esc_url($tp_thumb)?>')"></span><img src="<?php echo esc_url($tp_thumb)?>" alt="" loading="lazy"><?php endif?>
			</span>
			<span class="tp-latest-card-title"><?php echo $tp_report->title?></span>
			<?php // 1.8.1: 13인치 화면(카드 146px)에서 한 줄 메타 끝의 조회수가 잘려서, 작성자와 "날짜 · 조회"를 두 줄로 나눴다. 긴 닉네임이 와도 잘리는 건 닉네임뿐이다 ?>
			<span class="tp-latest-card-meta"><?php echo esc_html($tp_report->member_display)?></span>
			<span class="tp-latest-card-meta"><?php echo tp_kboard_date($tp_report)?> · <?php echo tp_kboard_views($tp_report)?></span>
		</a>
		<?php endforeach?>
	</div>

	<?php // 폰 전용 목록: 날짜는 줄 끝에 짧게(월.일). 5줄이면 한 화면 안에 끝난다 ?>
	<ul class="tp-latest-list">
		<?php foreach(array_slice($tp_reports, 0, 5) as $tp_report):?>
		<li><a href="<?php echo $url->getDocumentURLWithUID($tp_report->uid)?>"><b><?php echo $tp_report->title?></b><span class="tp-latest-list-date"><?php echo date('m.d', strtotime($tp_report->date))?></span></a></li>
		<?php endforeach?>
	</ul>
	<?php endif?>
	<?php if(!$tp_reports):?>
	<?php // 공지만 있고 제보가 없을 때도 빈 칸 대신 안내를 보여 준다 (KBoard는 목록이 아예 비었을 때만 안내를 띄운다) ?>
	<div class="kboard-latest-empty-list-message">아직 제보가 없어요. 첫 제보를 남겨 주세요.</div>
	<?php endif?>
</div>
<?php echo preg_replace('/>\s+</', '><', preg_replace('/\s+/', ' ', ob_get_clean()));
