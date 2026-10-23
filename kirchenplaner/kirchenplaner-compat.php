<?php
/** Shared input and API handling, compatible with PHP 7.0 and later. */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function kirchenplaner_scalar( $value ) {
    return is_scalar( $value ) ? (string) $value : '';
}

function kirchenplaner_request_text( $request, $key, $default = '' ) {
    return isset( $request[$key] ) && is_scalar( $request[$key] )
        ? sanitize_text_field( wp_unslash( (string) $request[$key] ) )
        : kirchenplaner_scalar( $default );
}

function kirchenplaner_meta_settings( $post_id, $key, $defaults ) {
    $stored = get_post_meta( $post_id, $key, true );
    $stored = is_array( $stored ) ? $stored : array();
    foreach ( $defaults as $name => $default ) {
        $stored[$name] = isset( $stored[$name] ) && is_scalar( $stored[$name] ) ? (string) $stored[$name] : $default;
    }
    return $stored;
}

function kirchenplaner_csv( $values ) {
    return is_array( $values ) ? implode( ',', array_map( 'kirchenplaner_scalar', $values ) ) : kirchenplaner_scalar( $values );
}

function kirchenplaner_search_choices( $settings, $key ) {
    $choices = array();
    if ( empty( $settings[$key] ) || ! is_array( $settings[$key] ) ) {
        return $choices;
    }
    foreach ( $settings[$key] as $value ) {
        $parts = explode( '|', kirchenplaner_scalar( $value ), 2 );
        if ( count( $parts ) === 2 ) {
            $choices[] = array( 'id' => $parts[0], 'name' => $parts[1] );
        }
    }
    return $choices;
}

function kirchenplaner_api_text( $url ) {
    // Cache successful responses only; credentials are part of the hashed key.
    $cache_key = 'kirchenplaner_' . md5( $url );
    $cached = get_transient( $cache_key );
    if ( is_string( $cached ) ) {
        return $cached;
    }
    $response = wp_remote_get( $url, array( 'timeout' => 10, 'limit_response_size' => 2 * MB_IN_BYTES ) );
    if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
        return '';
    }
    $body = html_entity_decode( wp_remote_retrieve_body( $response ), ENT_QUOTES, 'UTF-8' );
    set_transient( $cache_key, $body, 5 * MINUTE_IN_SECONDS );
    return $body;
}

function kirchenplaner_api_rows( $url ) {
    $rows = json_decode( kirchenplaner_api_text( $url ), true );
    return is_array( $rows ) ? $rows : array();
}
