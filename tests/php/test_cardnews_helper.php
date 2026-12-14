<?php
/** 카드뉴스 도우미: 올린 파일 검사, 주문 폼 줄 검사, 예약 시각, "다시 부르기" 조건. */

require_once __DIR__ . '/../../plugins/tp-cardnews-helper/tp-cardnews-helper.php';

/** 파일 머리 바이트만 흉내 낸 가짜 파일 */
function cn_file( $head ) {
	$path = tempnam( sys_get_temp_dir(), 'tpcn' );
	file_put_contents( $path, $head . str_repeat( "\0", 16 ) );
	register_shutdown_function( 'unlink', $path );
	return $path;
}

function cn_mp4() {
	return cn_file( "\0\0\0\x18ftypisom" );
}

function cn_jpg() {
	return cn_file( "\xff\xd8\xff\xe0" );
}

/** $_FILES 모양. $rows = [ 줄 번호 => [ 파일 이름, 경로, 오류 코드 ] ] */
function cn_uploads( $rows ) {
	$files = array();
	foreach ( $rows as $i => $row ) {
		$files['name'][ $i ]     = $row[0];
		$files['tmp_name'][ $i ] = $row[1];
		$files['error'][ $i ]    = $row[2] ?? UPLOAD_ERR_OK;
		$files['size'][ $i ]     = 1;
	}
	return $files;
}

function cn_error( $result, $needle ) {
	ok( is_wp_error( $result ), 'expected an error, got ' . var_export( $result, true ) );
	contains( $needle, $result->get_error_message() );
}

test(
	'sniff: recognises videos and images by their first bytes',
	function () {
		same( 'video', tp_cn_sniff( cn_mp4() ) );
		same( 'video', tp_cn_sniff( cn_file( "\x1a\x45\xdf\xa3" ) ) );
		same( 'image', tp_cn_sniff( cn_jpg() ) );
		same( 'image', tp_cn_sniff( cn_file( "\x89PNG\r\n\x1a\n" ) ) );
		same( 'image', tp_cn_sniff( cn_file( "RIFF\0\0\0\0WEBP" ) ) );
		same( '', tp_cn_sniff( cn_file( '<?php echo 1;' ) ) );
		same( '', tp_cn_sniff( cn_file( "RIFF\0\0\0\0WAVE" ) ) );
	}
);

test(
	'video rows: empty rows are skipped and card numbers are normalised',
	function () {
		$out = tp_cn_parse_video_rows(
			array( '3', '', '02' ),
			array( '', '', 'https://example.com/v' ),
			cn_uploads( array( 0 => array( 'my clip.MP4', cn_mp4() ) ) )
		);
		same( array( '2' => 'https://example.com/v' ), $out['videos'] );
		same( 'mp4', $out['files']['3']['ext'] );
		same( 'video', $out['files']['3']['kind'] );
		same( 'my-clip.MP4', $out['files']['3']['name'] );
	}
);

test(
	'video rows: missing or invalid card number, duplicate card, bad address',
	function () {
		$url = 'https://example.com/v';
		cn_error( tp_cn_parse_video_rows( array( '' ), array( $url ), array() ), '카드 번호' );
		cn_error( tp_cn_parse_video_rows( array( '0' ), array( $url ), array() ), '카드 번호' );
		cn_error( tp_cn_parse_video_rows( array( '2', '02' ), array( $url, $url ), array() ), '두 번' );
		cn_error( tp_cn_parse_video_rows( array( '2' ), array( 'javascript:alert(1)' ), array() ), 'https://' );
	}
);

test(
	'video rows: the cover card accepts a video file only',
	function () {
		cn_error( tp_cn_parse_video_rows( array( '1' ), array( 'https://example.com/v' ), array() ), '영상 파일만' );
		cn_error( tp_cn_parse_video_rows( array( '1' ), array( '' ), cn_uploads( array( array( 'a.jpg', cn_jpg() ) ) ) ), '1번(표지)' );
		same( 'video', tp_cn_parse_video_rows( array( '1' ), array( '' ), cn_uploads( array( array( 'a.mp4', cn_mp4() ) ) ) )['files']['1']['kind'] );
	}
);

test(
	'video rows: disguised files and interrupted uploads are rejected',
	function () {
		foreach ( array( array( 'a.mp4', cn_jpg() ), array( 'a.php', cn_mp4() ), array( 'a.jpg', cn_file( 'text' ) ) ) as $row ) {
			cn_error( tp_cn_parse_video_rows( array( '2' ), array( '' ), cn_uploads( array( $row ) ) ), '만 받아요' );
		}
		cn_error( tp_cn_parse_video_rows( array( '2' ), array( '' ), cn_uploads( array( array( 'a.mp4', '', UPLOAD_ERR_PARTIAL ) ) ) ), '멈췄어요' );
	}
);

test(
	'people: all fields optional, empty rows skipped, photo kept for later',
	function () {
		$photo = cn_jpg();
		$out   = tp_cn_parse_people(
			array( '가짜 이름', '', '' ),
			array( '', '', 'https://www.instagram.com/fake.account/' ),
			cn_uploads( array( 0 => array( 'p.JPG', $photo ) ) )
		);
		same(
			array(
				array( 'name' => '가짜 이름', 'insta' => '', 'tmp' => $photo, 'ext' => 'jpg' ),
				array( 'name' => '', 'insta' => 'https://www.instagram.com/fake.account/', 'tmp' => '', 'ext' => '' ),
			),
			$out
		);
	}
);

test(
	'people: photo alone, non-Instagram address and non-image photo are rejected',
	function () {
		cn_error( tp_cn_parse_people( array( '' ), array( '' ), cn_uploads( array( array( 'p.jpg', cn_jpg() ) ) ) ), '사진만' );
		cn_error( tp_cn_parse_people( array( 'A' ), array( 'https://instagram.com.example.com/a' ), array() ), '인스타 주소' );
		cn_error( tp_cn_parse_people( array( 'A' ), array( 'fake.account' ), array() ), '인스타 주소' );
		cn_error( tp_cn_parse_people( array( 'A' ), array( '' ), cn_uploads( array( array( 'p.mp4', cn_mp4() ) ) ), '광고 브랜드' ), "광고 브랜드 'A'" );
	}
);

// 계정 주소만 받아야 하는데 /p/, /reel/ 의 첫 조각이 계정 이름 규칙에 걸려 통과한다
expected_failure(
	'people: a post or reel link is not accepted as an account',
	function () {
		foreach ( array( 'https://www.instagram.com/p/AbC123/', 'https://www.instagram.com/reel/AbC123/' ) as $link ) {
			ok( is_wp_error( tp_cn_parse_people( array( 'A' ), array( $link ), array() ) ), "accepted $link" );
		}
	}
);

/** 가짜 zip. $entries = [ 경로 => 내용 ] */
function cn_zip( $entries ) {
	$path = tempnam( sys_get_temp_dir(), 'tpcn' );
	$zip  = new ZipArchive();
	$zip->open( $path, ZipArchive::OVERWRITE );
	foreach ( $entries as $name => $body ) {
		$zip->addFromString( $name, $body );
	}
	$zip->close();
	register_shutdown_function( 'unlink', $path );
	return $path;
}

test(
	'zip: takes the group name from figma/scan.json, else the file name',
	function () {
		same( '가짜 묶음', tp_cn_check_zip( cn_zip( array( 'figma/scan.json' => '{"group":{"name":"가짜 묶음"}}' ) ), 'up.zip' ) );
		same( 'up', tp_cn_check_zip( cn_zip( array( 'figma/scan.json' => '{}' ) ), 'up.ZIP' ) );
	}
);

test(
	'zip: rejects a broken file and a zip that is not from the Figma plugin',
	function () {
		cn_error( tp_cn_check_zip( cn_file( 'not a zip' ), 'up.zip' ), '열 수 없어요' );
		cn_error( tp_cn_check_zip( cn_zip( array( 'a.txt' => 'a' ) ), 'up.zip' ), 'scan.json' );
	}
);

/**
 * 함수가 안에서 "지금"을 직접 읽어서 시계를 고정할 수 없다. 대신 시간대를 옮겨 현지 시각이 원하는 요일·시각이 되게 한다.
 * (PHP는 +84:00 같은 값도 받는다. ±84시간이면 일주일 어느 때든 만들 수 있다)
 */
function cn_local_now( $weekday, $hour, $minute ) { // 1=월 … 7=일
	$utc   = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
	$now   = ( (int) $utc->format( 'N' ) - 1 ) * 1440 + (int) $utc->format( 'G' ) * 60 + (int) $utc->format( 'i' );
	$diff  = ( ( $weekday - 1 ) * 1440 + $hour * 60 + $minute - $now + 10080 ) % 10080;
	$diff  = $diff > 5040 ? $diff - 10080 : $diff;
	$zone  = new DateTimeZone( sprintf( '%s%02d:%02d', $diff < 0 ? '-' : '+', intdiv( abs( $diff ), 60 ), abs( $diff ) % 60 ) );
	$GLOBALS['WP']['timezone'] = $zone;
	$local = new DateTimeImmutable( 'now', $zone );
	same( (string) $weekday, $local->format( 'N' ), 'test clock' );
	return $local;
}

test(
	'schedule default: the coming Friday 08:30, moving a week once it is too close',
	function () {
		$cases = array(
			// 요일, 시, 분, 며칠 뒤 금요일
			array( 1, 12, 0, 4 ),
			array( 5, 8, 20, 0 ),
			array( 5, 8, 27, 7 ),
			array( 5, 9, 0, 7 ),
			array( 6, 0, 0, 6 ),
		);
		foreach ( $cases as list( $weekday, $hour, $minute, $days ) ) {
			$local = cn_local_now( $weekday, $hour, $minute );
			same( $local->modify( "+$days days" )->format( 'Y-m-d' ) . 'T08:30', tp_cn_default_when(), "weekday $weekday $hour:$minute" );
		}
	}
);

function cn_order( $over ) {
	return $over + array( 'status' => 'new', 'bell_err' => '', 'rang_at' => 0, 'started' => 0, 'has_zip' => false, 'feedback' => '' );
}

test(
	'recall: a bell error is shown for waiting orders only',
	function () {
		same( '실패', tp_cn_recall_reason( cn_order( array( 'bell_err' => '실패' ) ), 10000 ) );
		same( null, tp_cn_recall_reason( cn_order( array( 'status' => 'done', 'bell_err' => '실패' ) ), 10000 ) );
	}
);

test(
	'recall: offered after 15 minutes without pickup and after 45 minutes of work',
	function () {
		foreach ( array( 'new', 'revise', 'answered' ) as $status ) {
			$o = cn_order( array( 'status' => $status, 'rang_at' => 10000 ) );
			same( null, tp_cn_recall_reason( $o, 10000 + 900 ), $status );
			contains( '15분', tp_cn_recall_reason( $o, 10000 + 901 ) );
		}
		$o = cn_order( array( 'status' => 'working', 'started' => 10000 ) );
		same( null, tp_cn_recall_reason( $o, 10000 + 2700 ) );
		contains( '45분', tp_cn_recall_reason( $o, 10000 + 2701 ) );
	}
);

test(
	'recall: a failed order gets the button only when there is something to redo',
	function () {
		same( '', tp_cn_recall_reason( cn_order( array( 'status' => 'failed', 'has_zip' => true ) ), 10000 ) );
		same( '', tp_cn_recall_reason( cn_order( array( 'status' => 'failed', 'feedback' => '고쳐 주세요' ) ), 10000 ) );
		same( null, tp_cn_recall_reason( cn_order( array( 'status' => 'failed' ) ), 10000 ) );
	}
);
