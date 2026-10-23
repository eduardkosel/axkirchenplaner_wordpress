<?php

/**
 * Plugin Name:       Kirchenplaner
 * Plugin URI:        www.kirchenplaner.de
 * Description:       Plugin um Kirchenplaner-Daten von portal.kirchenplaner.de anzuzeigen
 * Version:           1.0.4
 * Requires at least: 6.5
 * Requires PHP:      7.0
 * Author:            Eduard Kosel
 * Author URI:        axi.st
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
    die;
}

require_once __DIR__ . '/library/apf/admin-page-framework.php';
require_once __DIR__ . '/kirchenplaner-compat.php';
require_once __DIR__ . '/kirchenplaner-settings.php';
require_once __DIR__ . '/kirchenplaner-cpt.php';

add_action('admin_menu', 'add_kirchenplaner_settings_page');
 
function add_kirchenplaner_settings_page() {
    add_submenu_page( 'edit.php?post_type=ax_kirchenplaner', 'Einstellungen', 'Einstellungen',
    'manage_options', 'kirchenplaner_settings', 'kirchenplaner_settings');
}


function update_kirchenplaner_options_admin_action(){
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Keine Berechtigung.', 'kirchenplaner' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'kirchenplaner_save_options' );
    update_option( 'kirchenplaner_apikey', kirchenplaner_request_text( $_POST, 'apikey' ) );
    update_option( 'kirchenplaner_apiurl', esc_url_raw( kirchenplaner_request_text( $_POST, 'apiurl' ) ) );
    $csslib = kirchenplaner_request_text( $_POST, 'csslib' );
    update_option( 'kirchenplaner_csslib', in_array( $csslib, array( '', 'bootstrap3', 'bootstrap4' ), true ) ? $csslib : '' );
    wp_safe_redirect( admin_url( 'edit.php?post_type=ax_kirchenplaner&page=kirchenplaner_settings&updated=1' ) );
    exit;
}

add_action( 'admin_action_update_kirchenplaner_options', 'update_kirchenplaner_options_admin_action' );

function kirchenplaner_add_scripts(){
    if(get_option('kirchenplaner_csslib', '') == 'bootstrap3'){
        wp_enqueue_script('jquery');
        wp_enqueue_script('bootstrap3', plugin_dir_url( __FILE__ ) . 'assets/Bootstrap3/js/bootstrap.min.js',array('jquery'), '1.0.4', true);
    }
    if(get_option('kirchenplaner_csslib', '') == 'bootstrap4'){
        wp_enqueue_script('jquery');
        wp_enqueue_script('bootstrap4', plugin_dir_url( __FILE__ ) . 'assets/Bootstrap4/js/bootstrap.min.js',array('jquery'), '1.0.4', true);
    }
    wp_enqueue_script('angular', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular.min.js',array(), '1.0.4', true);
    wp_enqueue_script('angular-animate', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular-animate.min.js',array('angular'), '1.0.4', true);
    wp_enqueue_script('angular-filter', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular-filter.min.js',array('angular'), '1.0.4', true);
    wp_enqueue_script('angular-locale_de-de', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular-locale_de-de.js',array('angular'), '1.0.4', true);
    wp_enqueue_script('angular-scroll', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular-scroll.min.js',array('angular'), '1.0.4', true);
    wp_enqueue_script('angular-ui-bootstrap', plugin_dir_url( __FILE__ ) . 'assets/Angular/libs/angular-ui-bootstrap.min.js',array('angular'), '1.0.4', true);
    wp_enqueue_script('underscore');
    wp_enqueue_script('kirchenplaner-app', plugin_dir_url( __FILE__ ) . 'assets/Angular/app.js',array('angular', 'angular-animate', 'angular-filter', 'angular-locale_de-de', 'angular-scroll', 'angular-ui-bootstrap', 'underscore'), '1.0.4', true);
    wp_enqueue_script('kirchenplaner-ctrl', plugin_dir_url( __FILE__ ) . 'assets/Angular/Controller/kirchenPlaner.js',array('kirchenplaner-app'), '1.0.4', true);
    wp_enqueue_script('kirchenplaner-modal-ctrl', plugin_dir_url( __FILE__ ) . 'assets/Angular/Controller/kirchenPlanerModal.js',array('kirchenplaner-ctrl'), '1.0.4', true);

}
//Load Scripts
add_action( 'wp_enqueue_scripts', 'kirchenplaner_add_scripts' );

function kirchenplaner_add_styles(){
    if(get_option('kirchenplaner_csslib', '') == 'bootstrap3'){
        wp_enqueue_style('bootstrap3', plugin_dir_url( __FILE__ ) . 'assets/Bootstrap3/css/bootstrap.css');
    }
    if(get_option('kirchenplaner_csslib', '') == 'bootstrap4'){
        wp_enqueue_style('bootstrap4', plugin_dir_url( __FILE__ ) . 'assets/Bootstrap4/css/bootstrap.css');
    }
    wp_enqueue_style('fontawesome',plugin_dir_url( __FILE__ ) . 'assets/FontAwesome/css/font-awesome.min.css');
    wp_enqueue_style('kirchenplaner',plugin_dir_url( __FILE__ ) . 'assets/Css/kirchenplaner.css');
}
//Load Styles
add_action( 'wp_enqueue_scripts', 'kirchenplaner_add_styles' );

function kirchenplaner_definitionen() {
    global $wpdb;
    $rows = $wpdb->get_results( "SELECT DISTINCT post_id, meta_value AS kId FROM {$wpdb->postmeta} WHERE meta_key = 'kirchenplanerId'", ARRAY_A );
    $config = array();
    foreach ( $rows as $row ) {
        $id = absint( $row['kId'] );
        if ( ! $id ) {
            continue;
        }
        $display = kirchenplaner_meta_settings( $row['post_id'], 'kirchenplaner_darstellung', array(
            'seitentyp' => 'auflistung', 'templatedatei' => '', 'detaillinktyp' => 'modal',
            'detailseite' => '', 'datumgruppieren' => 'ja', 'randfarben' => 'ja',
            'paginierungzeigen' => 'obenunten', 'eintraegeproseite' => '10',
            'feiertage' => 'protestantisch+katholisch', 'zusatztermine' => 'ja',
        ) );
        $query = kirchenplaner_meta_settings( $row['post_id'], 'kirchenplaner_query', array(
            'query_startdatum' => '', 'query_enddatum' => '', 'query_abruftage' => '365',
            'query_overridegemeinden' => '', 'query_unterorganisationen' => 'ja', 'query_termine' => '',
        ) );
        $search = kirchenplaner_meta_settings( $row['post_id'], 'kirchenplaner_search', array(
            'search_anzeigen' => 'oben', 'search_textsuche' => 'ja', 'search_kalender' => 'start', 'search_vergangenheit' => 'nein',
        ) );
        $template = 'details' === $display['seitentyp'] ? 'defaultDetail.html' : 'defaultListing.html';
        $config[$id] = array(
            'apiKey' => kirchenplaner_scalar( get_option( 'kirchenplaner_apikey', '' ) ),
            'apiUrl' => kirchenplaner_scalar( get_option( 'kirchenplaner_apiurl', 'https://www.portal.kirchenplaner.de' ) ),
            'baseUrl' => site_url(),
            'modalTemplate' => plugins_url( 'assets/Angular/Controller/kirchenPlanerModal.html', __FILE__ ),
            'pageId' => kirchenplaner_request_text( $_GET, 'p_id', get_permalink() ),
            'userGroup' => '4',
            'topics' => kirchenplaner_csv( isset( $query['query_rubriken'] ) ? $query['query_rubriken'] : array() ),
            'locations' => kirchenplaner_csv( isset( $query['query_orte'] ) ? $query['query_orte'] : array() ),
            'targetAudience' => kirchenplaner_csv( isset( $query['query_zielgruppen'] ) ? $query['query_zielgruppen'] : array() ),
            'htmlTemplate' => $display['templatedatei'] ? $display['templatedatei'] : plugins_url( 'assets/Angular/templates/' . $template, __FILE__ ),
            'detailLinkType' => $display['detaillinktyp'],
            'detailsPage' => $display['detailseite'] && 'modal' !== $display['detaillinktyp'] ? get_permalink( absint( $display['detailseite'] ) ) : '',
            'groupItems' => $display['datumgruppieren'], 'borderColors' => $display['randfarben'],
            'showPagination' => $display['paginierungzeigen'], 'format' => '',
            'startDate' => $query['query_startdatum'], 'endDate' => $query['query_enddatum'],
            'daysToFetch' => $query['query_abruftage'],
            'communities' => $query['query_overridegemeinden'] !== '' ? $query['query_overridegemeinden'] : kirchenplaner_csv( isset( $query['query_gemeinden'] ) ? $query['query_gemeinden'] : array() ),
            'includeSubCommunities' => $query['query_unterorganisationen'],
            'itemsPerPage' => $display['eintraegeproseite'], 'holidays' => $display['feiertage'],
            'additionalItems' => $display['zusatztermine'], 'items' => $query['query_termine'],
            'detailItem' => kirchenplaner_request_text( $_GET, 'v_id' ),
            'displaySearch' => $search['search_anzeigen'], 'searchWidth' => '',
            'searchTextSearch' => $search['search_textsuche'], 'searchTextSearchValue' => kirchenplaner_request_text( $_GET, 's' ),
            'searchCalendar' => $search['search_kalender'], 'searchPast' => $search['search_vergangenheit'],
            'searchCategories' => kirchenplaner_search_choices( $search, 'search_rubriken' ),
            'searchCategoryValue' => kirchenplaner_request_text( $_GET, 'kategorie' ),
            'searchTargetAudiences' => kirchenplaner_search_choices( $search, 'search_zielgruppen' ),
            'searchTargetAudienceValue' => kirchenplaner_request_text( $_GET, 'zielgruppe' ),
            'searchLocations' => kirchenplaner_search_choices( $search, 'search_orte' ),
            'searchLocationValue' => kirchenplaner_request_text( $_GET, 'ort' ),
            'searchCommunities' => kirchenplaner_search_choices( $search, 'search_gemeinden' ),
            'searchCommunityValue' => kirchenplaner_request_text( $_GET, 'gemeinde' ),
        );
    }
    echo '<script>var kirchenplaner_config = ' . wp_json_encode( (object) $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';</script>';
}
add_action( 'wp_footer', 'kirchenplaner_definitionen' );

function kirchenplaner_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'id' => '' ), $atts, 'kirchenplaner' );
    if ( ! is_scalar( $atts['id'] ) || ! ctype_digit( (string) $atts['id'] ) || ! absint( $atts['id'] ) ) {
        return '';
    }
    return '<div class="kirchenplaner" ng-controller="kirchenPlanerCtrl" ng-init="init_uid(' . absint( $atts['id'] ) . ')"><div ng-include="template"></div></div>';
}
add_shortcode( 'kirchenplaner', 'kirchenplaner_shortcode' );
