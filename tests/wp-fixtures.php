<?php
/** Local WordPress test fixtures. Never install on a production site. */
function kp_test_payload( $url ) {
    if ( strpos( $url, '/api/organisationen/' ) !== false ) { return '[["Testgemeinde",101]]'; }
    if ( strpos( $url, '/api/raeume/' ) !== false ) { return '[[201,"Testkirche"]]'; }
    if ( strpos( $url, '/api/themen/' ) !== false ) { return "Gottesdienst|301\nMusik|302"; }
    if ( strpos( $url, '/api/zielgruppen/' ) !== false ) { return "Alle|401"; }
    return '{"termine":[{"id":501,"titel":"Testgottesdienst","untertitel":"","ansprechpartner":"","beginn_datum_zwingend":"23.10.2026","beginn_zeit_zwingend":"10:00","beginn_wochentag_kurz_zwingend":"Fr","beginn_feiertage":"","beginn_kath_feiertage":"","beginn_prot_feiertage":"","raum_name_lang":"Testkirche","raum_ort":"Testort","raum_teilort":"","raum_str":"Testweg 1","raum_plz":"12345","farbe":"#123456"}],"total_count":1}';
}
add_filter( 'pre_http_request', function( $pre, $args, $url ) {
    if ( strpos( $url, '/api/' ) === false ) { return $pre; }
    $mode = get_option( 'kp_test_api_mode', 'valid' );
    if ( $mode === 'error' ) { return new WP_Error( 'test_network', 'Simulated network failure' ); }
    return array( 'headers' => array(), 'body' => $mode === 'invalid' ? 'not-json' : kp_test_payload( $url ), 'response' => array( 'code' => $mode === 'http500' ? 500 : 200, 'message' => 'Test' ), 'cookies' => array() );
}, 10, 3 );
add_action( 'init', function() {
    if ( strpos( $_SERVER['REQUEST_URI'], '/api/' ) !== false ) {
        header( 'Content-Type: application/json' );
        echo kp_test_payload( $_SERVER['REQUEST_URI'] );
        exit;
    }
}, 0 );
