<?php
/**
 * 플러그인이 부르는 WordPress 함수의 가짜(stub).
 * 실제 WordPress의 동작을 흉내 내는 최소한만 적었다. 값은 $GLOBALS['WP']에 담고 테스트마다 비운다.
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );

$FILTERS = array(); // 플러그인을 읽을 때 한 번 등록되므로 wp_reset()에서 지우지 않는다

function wp_reset() {
	$GLOBALS['WP'] = array(
		'options'    => array(),
		'transients' => array(), // key => array( 값, 만료 시각 )
		'clock'      => 1000,    // transient 만료 계산용 가짜 시계(초)
		'meta'       => array(), // "$post_id:$key" => 값
		'http'       => null,    // wp_remote_get에 답할 함수
		'requests'   => array(),
		'timezone'   => new DateTimeZone( 'Asia/Seoul' ),
		'post'       => null,
		'singular'   => false,
		'queried_id' => 0,
		'tags'       => array(), // post_id => 태그 slug 목록
		'get_posts'  => null,
		'stats'      => array(),
	);
	$_SERVER['REMOTE_ADDR'] = '203.0.113.1';
	unset( $GLOBALS['tp_wk_issue_moved'] );
}
wp_reset();

// ── 훅: 이름 없는 함수로 등록한 필터는 여기서 꺼내 부른다 ──
function add_filter( $hook, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['FILTERS'][ $hook ][] = $callback;
}
function add_action( $hook, $callback, $priority = 10, $args = 1 ) {}

// ── 저장소 ──
function get_option( $name, $default = false ) {
	return $GLOBALS['WP']['options'][ $name ] ?? $default;
}
function update_option( $name, $value, $autoload = null ) {
	$GLOBALS['WP']['options'][ $name ] = $value;
}
function delete_option( $name ) {
	unset( $GLOBALS['WP']['options'][ $name ] );
}
function get_transient( $key ) {
	$hit = $GLOBALS['WP']['transients'][ $key ] ?? null;
	return $hit && $hit[1] > $GLOBALS['WP']['clock'] ? $hit[0] : false;
}
function set_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['WP']['transients'][ $key ] = array( $value, $GLOBALS['WP']['clock'] + $ttl );
}
function delete_transient( $key ) {
	unset( $GLOBALS['WP']['transients'][ $key ] );
}
function get_post_meta( $post_id, $key, $single = false ) {
	return $GLOBALS['WP']['meta'][ "$post_id:$key" ] ?? '';
}

// ── HTTP: 네트워크를 쓰지 않는다 ──
function wp_remote_get( $url, $args = array() ) {
	$GLOBALS['WP']['requests'][] = array( $url, $args );
	ok( is_callable( $GLOBALS['WP']['http'] ), "unexpected HTTP request: $url" );
	return $GLOBALS['WP']['http']( $url, $args );
}
function wp_remote_retrieve_response_code( $response ) {
	return $response['code'];
}
function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}

class WP_Error {
	public function __construct( public $code = '', public $message = '' ) {}
	public function get_error_message() {
		return $this->message;
	}
}
function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

class WP_REST_Request {
	public function __construct( private $params = array() ) {}
	public function get_param( $name ) {
		return $this->params[ $name ] ?? null;
	}
}
class WP_REST_Response {
	public function __construct( public $data = null, public $status = 200 ) {}
}

// ── 글자 처리 ──
function wp_strip_all_tags( $text ) {
	return trim( strip_tags( preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text ) ) );
}
function strip_shortcodes( $text ) {
	return preg_replace( '/\[\/?kboard[^\]]*\]/', '', $text );
}
function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES );
}
function esc_url_raw( $url, $protocols = null ) {
	return preg_match( '#^https?://#i', (string) $url ) ? (string) $url : '';
}
function sanitize_text_field( $text ) {
	return trim( strip_tags( (string) $text ) );
}
function sanitize_file_name( $name ) {
	return str_replace( ' ', '-', basename( (string) $name ) );
}
function sanitize_email( $email ) {
	return trim( (string) $email );
}
function is_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}
function wp_salt() {
	return 'fake-salt';
}
function number_format_i18n( $number ) {
	return number_format( $number );
}
function wp_rand( $min, $max ) {
	return $min;
}

// ── 글·페이지 ──
class WP_Post {
	public function __construct( public $ID = 0, public $post_content = '', public $post_excerpt = '' ) {}
}
function get_post() {
	return $GLOBALS['WP']['post'];
}
function get_post_thumbnail_id() {
	return 0;
}
function post_password_required( $post ) {
	return false;
}
function is_singular( $type = null ) {
	return $GLOBALS['WP']['singular'];
}
function is_front_page() {
	return false;
}
function get_queried_object_id() {
	return $GLOBALS['WP']['queried_id'];
}
function has_tag( $slug, $post_id ) {
	return in_array( $slug, $GLOBALS['WP']['tags'][ $post_id ] ?? array(), true );
}
function get_category_by_slug( $slug ) {
	return (object) array( 'term_id' => 11 );
}
function get_term_by( $field, $value, $taxonomy ) {
	return (object) array( 'term_id' => 22 );
}
function get_posts( $args ) {
	return $GLOBALS['WP']['get_posts']( $args );
}
function wp_timezone() {
	return $GLOBALS['WP']['timezone'];
}

require __DIR__ . '/jetpack_stub.php'; // 이름공간이 다른 선언은 파일을 나눠야 한다
