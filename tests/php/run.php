<?php
/**
 * PHP 플러그인 회귀 테스트 실행기. Composer·PHPUnit 없이 `php tests/php/run.php`로 돌린다.
 * WordPress는 stubs.php의 가짜 함수로 대신하므로, 여기서 확인하는 것은 플러그인 쪽 로직뿐이다.
 */

error_reporting( E_ALL );
// 경고나 deprecated도 그냥 지나가지 않고 그 테스트의 실패가 되게 한다
set_error_handler(
	function ( $severity, $message, $file, $line ) {
		if ( ! ( error_reporting() & $severity ) ) {
			return false; // @로 끈 경고
		}
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

require __DIR__ . '/stubs.php';

$TESTS = array();

function test( $name, $fn ) {
	$GLOBALS['TESTS'][] = array( $name, $fn, false );
}

/** 알고 있지만 아직 고치지 않은 버그. 통과해 버리면(=고쳐지면) 알려서 일반 테스트로 옮기게 한다 */
function expected_failure( $name, $fn ) {
	$GLOBALS['TESTS'][] = array( $name, $fn, true );
}

class Failed extends Exception {}

function same( $expected, $actual, $label = '' ) {
	if ( $expected !== $actual ) {
		throw new Failed( trim( $label . ' expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) ) );
	}
}

function ok( $condition, $label ) {
	if ( ! $condition ) {
		throw new Failed( $label );
	}
}

function contains( $needle, $haystack ) {
	ok( str_contains( $haystack, $needle ), 'missing ' . var_export( $needle, true ) . ' in ' . var_export( $haystack, true ) );
}

function lacks( $needle, $haystack ) {
	ok( ! str_contains( $haystack, $needle ), 'unexpected ' . var_export( $needle, true ) . ' in ' . var_export( $haystack, true ) );
}

foreach ( glob( __DIR__ . '/test_*.php' ) as $file ) {
	require $file;
}

$passed   = 0;
$expected = 0;
$failed   = array();
foreach ( $TESTS as list( $name, $fn, $known_bug ) ) {
	wp_reset();
	$error = null;
	try {
		$fn();
	} catch ( Failed $e ) {
		$error = $e->getMessage();
	} catch ( Throwable $e ) {
		$error = get_class( $e ) . ': ' . $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')';
		// 실패 예상 테스트가 엉뚱한 오류(테스트 자체의 실수)로 통과 처리되지 않게 한다
		$known_bug = false;
	}
	if ( null === $error && ! $known_bug ) {
		++$passed;
	} elseif ( null !== $error && $known_bug ) {
		++$expected;
		echo "expected failure: $name\n";
	} else {
		$failed[] = $name . ' — ' . ( $error ?? '통과했습니다. 버그가 고쳐졌다면 expected_failure를 test로 바꾸세요' );
	}
}

foreach ( $failed as $line ) {
	echo "FAIL: $line\n";
}
printf( "%d tests: %d passed, %d expected failures, %d failed\n", count( $TESTS ), $passed, $expected, count( $failed ) );
exit( $failed ? 1 : 0 );
