<?php
/** Run with KP_WP_ROOT pointing at a disposable WordPress installation. */
if ( PHP_SAPI !== 'cli' || ! getenv( 'KP_WP_ROOT' ) ) { exit( 1 ); }
$plugin_errors = array();
set_error_handler( function( $level, $message, $file, $line ) use ( &$plugin_errors ) {
    if ( strpos( str_replace( '\\', '/', $file ), '/kirchenplaner/' ) !== false && ( error_reporting() & $level ) ) {
        $plugin_errors[] = "$message ($file:$line)";
        return true;
    }
    return false;
} );
require rtrim( getenv( 'KP_WP_ROOT' ), '/\\' ) . '/wp-load.php';
function kp_assert( $value, $message ) {
    if ( ! $value ) { throw new Exception( $message ); }
}
kp_assert( post_type_exists( 'ax_kirchenplaner' ), 'Post type missing' );
kp_assert( shortcode_exists( 'kirchenplaner' ), 'Shortcode missing' );
kp_assert( do_shortcode( '[kirchenplaner]' ) === '', 'Missing ID accepted' );
kp_assert( do_shortcode( '[kirchenplaner id="bad"]' ) === '', 'Invalid ID accepted' );
kp_assert( strpos( do_shortcode( '[kirchenplaner id="1"]' ), 'init_uid(1)' ) !== false, 'Valid shortcode broken' );
if ( ! username_exists( 'kp_subscriber' ) ) {
    $subscriber_id = wp_create_user( 'kp_subscriber', 'LocalSubscriber-2026', 'subscriber@example.org' );
    (new WP_User( $subscriber_id ))->set_role( 'subscriber' );
}
$id = wp_insert_post( array( 'post_type' => 'ax_kirchenplaner', 'post_title' => 'Legacy incomplete settings', 'post_status' => 'publish' ) );
update_post_meta( $id, 'kirchenplanerId', '90001' );
// Empty/legacy metadata must work without array-offset warnings or TypeErrors.
update_post_meta( $id, 'kirchenplaner_query', array( 'query_rubriken' => '301', 'query_gemeinden' => null ) );
update_post_meta( $id, 'kirchenplaner_search', array( 'search_orte' => 'bad', 'search_rubriken' => array( 'broken', '301|Name|With separator', array() ) ) );
$_GET = array( 'ort' => array( 'bad' ), 'zielgruppe' => '401', 'gemeinde' => '101', 's' => '</script><script>alert(1)</script>"' );
ob_start(); kirchenplaner_definitionen(); $html = ob_get_clean();
kp_assert( preg_match( '/var kirchenplaner_config = (.*);<\/script>/', $html, $matches ), 'Config missing' );
$config = json_decode( $matches[1], true );
kp_assert( is_array( $config ), 'Invalid JSON configuration' );
kp_assert( $config[90001]['itemsPerPage'] === '10', 'Missing display defaults' );
kp_assert( $config[90001]['topics'] === '301', 'Legacy scalar selection broken' );
kp_assert( $config[90001]['searchTargetAudienceValue'] === '401', 'Target audience not forwarded' );
kp_assert( $config[90001]['searchLocationValue'] === '', 'Array query parameter accepted' );
kp_assert( $config[90001]['searchCategories'][0]['name'] === 'Name|With separator', 'Search choice parser broken' );
kp_assert( substr_count( $html, '</script>' ) === 1, 'Unsafe script serialization' );
wp_delete_post( $id, true );
$_GET = array();
foreach ( array( 'error', 'invalid', 'http500', 'valid' ) as $mode ) {
    update_option( 'kp_test_api_mode', $mode );
    $url = 'https://fixture.invalid/api/organisationen/' . $mode . '-' . uniqid();
    $rows = kirchenplaner_api_rows( $url );
    kp_assert( is_array( $rows ), 'API helper returned non-array' );
    kp_assert( $mode === 'valid' ? count( $rows ) === 1 : $rows === array(), 'API mode failed: ' . $mode );
}
update_option( 'kp_test_api_mode', 'valid' );
// An actual shortcode Page for browser rendering checks.
$planner = wp_insert_post( array( 'post_type' => 'ax_kirchenplaner', 'post_title' => 'Browser fixture', 'post_status' => 'publish' ) );
update_post_meta( $planner, 'kirchenplanerId', '90002' );
update_post_meta( $planner, 'kirchenplaner_search', array( 'search_rubriken' => array( '301|Gottesdienst' ) ) );
$page = get_page_by_path( 'kp-browser-test' );
$page_id = wp_insert_post( array( 'ID' => $page ? $page->ID : 0, 'post_type' => 'page', 'post_name' => 'kp-browser-test', 'post_title' => 'Kirchenplaner Browsertest', 'post_status' => 'publish', 'post_content' => '[kirchenplaner id="90002"]' ) );
kp_assert( empty( $plugin_errors ), implode( "\n", $plugin_errors ) );
echo json_encode( array( 'php' => PHP_VERSION, 'wordpress' => $GLOBALS['wp_version'], 'page_id' => $page_id, 'checks' => 'shortcodes, legacy metadata, defaults, query input, JSON escaping, API errors and valid responses' ) ) . "\n";
