<?php
require_once __DIR__ . '/library/apf/admin-page-framework.php';

class Kirchenplaner_PostType extends AdminPageFramework_PostType {
    public function setUp() {
 
        $this->setArguments(
            array( // argument - for the array structure, refer to http://codex.wordpress.org/Function_Reference/register_post_type#Arguments
                'labels' => array(
                    'name'               => 'Kirchenplaner',
                    'add_new_item'       => __( 'Neuen Kirchenplaner anlegen', 'kirchenplaner' ),
                    'plugin_action_link' => __( 'Kirchenplaner', 'kirchenplaner' ), // (framework specific key). [3.0.6+]
                ),
                'supports'          => array( 'title' ), // e.g. array( 'title', 'editor', 'comments', 'thumbnail', 'excerpt' ),
                'public'            => true,
                'menu_icon'         => 'dashicons-wordpress'
            )    
        );    
 
    }

    public function columns_ax_kirchenplaner( $aHeaderColumns ) {
        return array_merge(
            $aHeaderColumns,
            array(
                'shortcode'         => __( 'Shortcode', 'kirchenplaner'),
            )
        );
    }

    public function cell_ax_kirchenplaner_shortcode( $sCell, $iPostID ) {
        return sprintf( __( '<input type="text" value="[kirchenplaner id=&quot;%1$s&quot;]" readonly/>', 'admin-page-framework-loader' ), esc_attr( get_post_meta( $iPostID, 'kirchenplanerId', true ) ));
    }

}

new Kirchenplaner_PostType('ax_kirchenplaner');

class Kirchenplaner_SettingsMetaBox extends AdminPageFramework_MetaBox {

    /*
     * Use the setUp() method to define settings of this meta box.
     */
    public function setUp() {

        global $wpdb;
        $prefix = $wpdb->prefix;
        /**
         * Initialize Data
         */

        $kirchenplaner_id = '';
        if(isset($_GET['post'])){ 
            $kirchenplaner_id = intval(get_post_meta($_GET['post'], 'kirchenplanerId', true));
        }
        if(!$kirchenplaner_id){
            $sql = "SELECT MAX(CAST(meta_value AS UNSIGNED)) FROM ".$prefix."postmeta WHERE meta_key = 'kirchenplanerId'";
            $kirchenplaner_id = intval($wpdb->get_var($sql)) + 1;
        } 


        $pages = get_pages(); 
        $pagesSelect = array('' => '');
        foreach ( $pages as $page ) {
            $pagesSelect[$page->ID] = $page->post_title;
        }

        $apiUrl = get_option('kirchenplaner_apiurl');
        $apiKey = get_option('kirchenplaner_apikey');
		
        $gemeinden_url = $apiUrl."/api/organisationen/".rawurlencode( wp_json_encode( array( 'key' => kirchenplaner_scalar( $apiKey ) ) ) );
        $themen_url = $apiUrl."/api/themen/";
        $orte_url = $apiUrl."/api/raeume/".rawurlencode( wp_json_encode( array( 'key' => kirchenplaner_scalar( $apiKey ) ) ) );
        $zielgruppen_url = $apiUrl."/api/zielgruppen/".rawurlencode( wp_json_encode( array( 'key' => kirchenplaner_scalar( $apiKey ) ) ) );

        $gemeinden = [];
        $gemeindenSelect = array('' => '');
        $gemeindeSearchSelect = array('' => '');
        if($apiKey){
            $gemeinden = kirchenplaner_api_rows( $gemeinden_url );
            if(count($gemeinden)){
                foreach($gemeinden as $c){
                    if ( ! is_array( $c ) || ! isset( $c[0], $c[1] ) || ! is_scalar( $c[0] ) || ! is_scalar( $c[1] ) ) { continue; }
                    $gemeindenSelect[$c[1]] = $c[0]." (".$c[1].")";
                    $gemeindeSearchSelect[$c[1].'|'.$c[0]] = $c[0]." (".$c[1].")";
                }
            }
        }
        
        $themen = [];
        $themenSelect = array('' => '');
        $themenSearchSelect = array('' => '');
        if($apiKey){
            $themen = kirchenplaner_api_text( $themen_url );
            $themen = explode("\n",$themen);
            if(count($themen)){
                foreach($themen as $c){
                    $t = explode("|", $c);
                    if(isset($t[1])){
                        $themenSelect[$t[1]] = $t[0];
                        $themenSearchSelect[$t[1].'|'.$t[0]] = $t[0];
                    }
                }
            }
        }

        $zielgruppen = [];
        $zielgruppenSelect = array('' => '');
        $zielgruppenSearchSelect = array('' => '');
        if($apiKey){
            $zielgruppen = kirchenplaner_api_text( $zielgruppen_url );
            $zielgruppen = explode("\n",$zielgruppen);
            if(count($zielgruppen)){
                foreach($zielgruppen as $c){
                    $t = explode("|", $c);
                    if(isset($t[1])){
                        $zielgruppenSelect[$t[1]] = $t[0];
                        $zielgruppenSearchSelect[$t[1].'|'.$t[0]] = $t[0];
                    }
                }
            }
        }

        $orte = [];
        $orteSelect = array('' => '');
        $orteSearchSelect = array('' => '');
        if($apiKey){
            $orte = kirchenplaner_api_rows( $orte_url );
            if(count($orte)){
                foreach($orte as $c){
                    if ( ! is_array( $c ) || ! isset( $c[0], $c[1] ) || ! is_scalar( $c[0] ) || ! is_scalar( $c[1] ) ) { continue; }
                    $orteSelect[$c[0]] = $c[1]." (".$c[0].")";
                    $orteSearchSelect[$c[0].'|'.$c[1]] = $c[1];
                }
            }
        }

        $this->addSettingSections(
            array(
                'section_id'        => 'kirchenplaner_darstellung',
                'section_tab_slug'  => 'kirchenplaner_settings',
                'title'             => __( 'Darstellung', 'admin-page-framework-demo' ),
                'description'       => __( 'Optionen fÃ¼r die Darstellung des Kirchenplaners', 'admin-page-framework-demo' ),
            )
        );

        $this->addSettingSections(
            array(
                'section_id'        => 'kirchenplaner_query',
                'section_tab_slug'  => 'kirchenplaner_settings',
                'title'             => __( 'Query', 'admin-page-framework-demo' ),
                'description'       => __( 'Optionen fÃ¼r die Queries gegen die Kirchenplaner API', 'admin-page-framework-demo' ),
            )
        );

        $this->addSettingSections(
            array(
                'section_id'        => 'kirchenplaner_search',
                'section_tab_slug'  => 'kirchenplaner_settings',
                'title'             => __( 'Suche', 'admin-page-framework-demo' ),
                'description'       => __( 'Optionen fÃ¼r die Suche im Kirchenplaner', 'admin-page-framework-demo' ),
            )
        );
    
        /**
         * Adds setting fields in the meta box.
         */

        $this->addSettingFields(
            array( 
                'field_id'      => 'kirchenplanerId',
                'type'          => 'hidden', 
                'value'         => $kirchenplaner_id, 
            )
        );

        $this->addSettingFields(
            'kirchenplaner_search', 
            array( 
                'title'     => __( 'Suche benutzen?', 'kirchenplaner' ),
                'field_id'      => 'search.anzeigen',
                'type'          => 'select', 
                'default'       => 'oben',
                'label'         => array(  
                    'nein'     => __( 'Ausblenden' ), 
                    'oben'   => __( 'Ãœber den Ergebnissen' ),
                    'links'   => __( 'Links von den Ergebnissen' ),
                    'rechts'   => __( 'Rechts von den Ergebnissen' ),
                ),  
            ),
            array( 
                'title'     => __( 'Datumselektor?', 'kirchenplaner' ),
                'field_id'      => 'search.kalender',
                'type'          => 'select', 
                'default'       => 'start',
                'label'         => array(  
                    'nein'     => __( 'Ausblenden' ), 
                    'start'   => __( 'Startdatum' ),
                    'startende'   => __( 'Start- und Enddatum' ),
                    'kalender'   => __( 'Kalender' ),
                ),  
            ),
            array( 
                'title'     => __( 'Datumsselektion in Vergangenheit erlauben?', 'kirchenplaner' ),
                'field_id'      => 'search.vergangenheit',
                'type'          => 'select', 
                'default'       => 'nein',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            ),
            array( 
                'title'         => __('Gemeinden (kommasepariert) - Ãœberschreibt Gemeinden Multiselect - Schema: ID|Name, ID2|Name2'),
                'field_id'      => 'search.overridegemeinden',
                'type'              => 'text',
                'attributes'        => array( 
                    'size' => 100, 
                )
            ),
            array( 
                'title'     => __( 'Gemeinden', 'kirchenplaner' ),
                'field_id'      => 'search.gemeinden',
                'is_multiple'   => true,  
                'label'         => $gemeindeSearchSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Gemeinden auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Kategorien', 'kirchenplaner' ),
                'field_id'      => 'search.rubriken',
                'is_multiple'   => true,  
                'label'         => $themenSearchSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Kategorien auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Zielgruppen', 'kirchenplaner' ),
                'field_id'      => 'search.zielgruppen',
                'is_multiple'   => true,  
                'label'         => $zielgruppenSearchSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Zielgruppen auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Orte', 'kirchenplaner' ),
                'field_id'      => 'search.orte',
                'is_multiple'   => true,  
                'label'         => $orteSearchSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Orte auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Volltextsuche anzeigen?', 'kirchenplaner' ),
                'field_id'      => 'search.textsuche',
                'type'          => 'select', 
                'default'       => 'ja',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            )
        );

        $this->addSettingFields(
            'kirchenplaner_query', 
            array( 
                'title' => __('Startdatum (Leer fÃ¼r aktuellen Tag)'), 
                'field_id'  => 'query.startdatum',
                'type'              => 'text', 
                'attributes'        => array( 
                    'size' => 40, 
                    'placeholder' => 'YYYY-MM-DD', 
                ), 
            ),
            array( 
                'title' => __('Enddatum (Muss nach dem Startdatum liegen, falls angegegeben)'), 
                'field_id'  => 'query.enddatum',
                'type'              => 'text', 
                'attributes'        => array( 
                    'size' => 40, 
                    'placeholder' => 'YYYY-MM-DD', 
                ), 
            ),
            array( 
                'title'         => __('Abzurufende Tage (nur wenn EndDatum leer)'),
                'field_id'      => 'query.abruftage',
                'type'              => 'number', 
                'default'       => 365
            ),
            array( 
                'title'         => __('Gemeinden (kommasepariert) - Ãœberschreibt Gemeinden Multiselect'),
                'field_id'      => 'query.overridegemeinden',
                'type'              => 'text',
                'attributes'        => array( 
                    'size' => 100, 
                )
            ),
            array( 
                'title'     => __( 'Gemeinden', 'kirchenplaner' ),
                'field_id'      => 'query.gemeinden',
                'is_multiple'   => true,  
                'label'         => $gemeindenSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Gemeinden auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Unteroganisationen einschlieÃŸen?', 'kirchenplaner' ),
                'field_id'      => 'query.unterorganisationen',
                'type'          => 'select', 
                'default'       => 'ja',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            ),
            array( 
                'title'     => __( 'Kategorien', 'kirchenplaner' ),
                'field_id'      => 'query.rubriken',
                'is_multiple'   => true,  
                'label'         => $themenSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Kategorien auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Zielgruppen', 'kirchenplaner' ),
                'field_id'      => 'query.zielgruppen',
                'is_multiple'   => true,  
                'label'         => $zielgruppenSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Zielgruppen auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'     => __( 'Orte', 'kirchenplaner' ),
                'field_id'      => 'query.orte',
                'is_multiple'   => true,  
                'label'         => $orteSelect,
                'type'          => 'select2',
                'options'         => array(
                    'width'             => '50%',
                    'placeholder'       => 'Orte auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'         => __('Veranstaltungs-IDs (mit Komma getrennt)'),
                'field_id'      => 'query.termine',
                'type'              => 'text',
                'attributes'        => array( 
                    'size' => 100, 
                )
            )
        );

        $this->addSettingFields(
            'kirchenplaner_darstellung', 
            array( 
                'title'     => __( 'Seitentyp', 'kirchenplaner' ),
                'field_id'      => 'seitentyp',
                'type'          => 'select', 
                'default'       => 'auflistung',
                'label'         => array(  
                    'auflistung'     => __( 'Auflistung' ), 
                    'details'   => __( 'Details' ),
                ),  
            ),
            array(
                'title' => __('Custom HTML Template'), 
                'field_id'  => 'templatedatei',
                'type'          => 'path', 
                'options'       => array( 
                    'root'              => ABSPATH, 
                    'fileExtensions'    => 'html', 
                ),   
            ),
            array(
                'title' => __('Custom CSS'), 
                'field_id' => 'cssdatei',
                'type'          => 'path', 
                'options'       => array( 
                    'root'              => ABSPATH, 
                    'fileExtensions'    => 'css', 
                ),    
            ),  
            array( 
                'title'     => __( 'Verlinkung zu den Details', 'kirchenplaner' ),
                'field_id'      => 'detaillinktyp',
                'type'          => 'select', 
                'default'       => 'modal', // the index key of the label array 
                'label'         => array(  
                    'modal'             => __( 'per Modal Popup', 'kirchenplaner' ), 
                    'linkdetailseite'   => __( 'per Link zur Detailseite', 'kirchenplaner' ), 
                ),     
            ),
            array( 
                'title'     => __( 'Seite fÃ¼r Details (bei Verlinkung zu den Details)', 'kirchenplaner' ),
                'field_id'      => 'detailseite',
                'label'         => $pagesSelect,
                'type'          => 'select2',
                'options'         => array(
                    'placeholder'       => 'Seite auswÃ¤hlen'
                ), 
            ),
            array( 
                'title'         => __('EintrÃ¤ge pro Seite'),
                'field_id'      => 'eintraegeproseite',
                'type'              => 'number', 
                'default'       => 10
            ),
            array( 
                'title'     => __( 'Feiertage', 'kirchenplaner' ),
                'field_id'      => 'feiertage',
                'type'          => 'select', 
                'default'       => 'protestantisch+katholisch',
                'label'         => array(  
                    'keine'             => __( 'Keine', 'kirchenplaner' ), 
                    'protestantisch'   => __( 'Protestantisch', 'kirchenplaner' ), 
                    'katholisch'   => __( 'Katholisch', 'kirchenplaner' ), 
                    'protestantisch+katholisch'   => __( 'Protestantisch + Katholisch', 'kirchenplaner' )
                )
            ),
            array( 
                'title'     => __( 'Termine nach Datum gruppieren?', 'kirchenplaner' ),
                'field_id'      => 'datumgruppieren',
                'type'          => 'select', 
                'default'       => 'ja',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            ),
            array( 
                'title'     => __( 'Termine farblich hervorheben?', 'kirchenplaner' ),
                'field_id'      => 'randfarben',
                'type'          => 'select', 
                'default'       => 'ja',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            ),
            array( 
                'title'     => __( 'Paginierung anzeigen?', 'kirchenplaner' ),
                'field_id'      => 'paginierungzeigen',
                'type'          => 'select', 
                'default'       => 'obenunten',
                'label'         => array(  
                    'oben'     => __( 'Oben' ), 
                    'unten'   => __( 'Unten' ),
                    'obenunten'   => __( 'Oben und Unten' ),
                    'ausblenden'   => __( 'Ausblenden' ),
                ),  
            ),
            array( 
                'title'     => __( 'Zusatztermine anzeigen?', 'kirchenplaner' ),
                'field_id'      => 'zusatztermine',
                'type'          => 'select', 
                'default'       => 'ja',
                'label'         => array(  
                    'ja'     => __( 'Ja' ), 
                    'nein'   => __( 'Nein' ),
                ),  
            )
        );     
    }

    public function load() {
        new Select2CustomFieldType( 'Kirchenplaner_SettingsMetaBox' );
        new PathCustomFieldType( 'Kirchenplaner_SettingsMetaBox' );
    }
}

new Kirchenplaner_SettingsMetaBox(
    null,   // meta box ID - can be null.
    'Kirchenplaner Settings', // title
    'ax_kirchenplaner',               // post type slugs: post, page, etc.
    'normal',                                      // context
    'low'                                          // priority
);

?>