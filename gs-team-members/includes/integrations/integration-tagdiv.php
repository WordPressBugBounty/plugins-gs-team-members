<?php
namespace GSTEAM;

/**
 * Protect direct access
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class Integration_TagDiv {

	private static $_instance = null;
        
    public static function get_instance() {

        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }

        return self::$_instance;
        
    }

    public function __construct() {
        add_action( 'td_global_after', [ $this, 'register_block' ] );
        add_action( 'init', [ $this, 'translate_block_labels' ], 0 );
        add_action( 'wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action( 'admin_enqueue_scripts', [$this, 'block_css'] );
    }

    public function block_css() {
        $icon = GSTEAM_PLUGIN_URI . '/assets/img/icon.svg';
        $css = sprintf( ".tdc-element-ico.tdc-ico-td_gs_team{background-image:url('%s');background-position:center center;background-size:cover}", esc_url_raw($icon) );
        wp_add_inline_style('td_composer_edit', $css);
    }

    public function enqueue_scripts() {

        global $load_in_composer_iframe;

        if ( $load_in_composer_iframe ) {
		
            // Register Styles
            plugin()->scripts->wp_enqueue_style_all( 'public', ['gs-team-divi-public'] );
            
            // Register Scripts
            plugin()->scripts->wp_enqueue_script_all( 'public', ['gs-cpb-scroller'] );
    
            add_fs_script( 'gs-team-public' );

            wp_add_inline_script( 'gs-team-public', "setInterval(function(){jQuery(document).trigger('gsteam:scripts:reprocess');},500);" );

        }

    }

    public function register_block() {
        
        $file = plugin_dir_path( __FILE__ ) . 'includes/gs-team-block.php';

        \td_api_block::add( 'td_gs_team', array(

            'map_in_visual_composer' => false,
            'map_in_td_composer'     => true,
            // Newspaper registers blocks before init, when WordPress 6.7+ refuses
            // to load translations, so the labels are translated on init.
            "name"                   => 'GS Team Members',
            "base"                   => 'td_gs_team',
            "class"                  => 'td_gs_team',
            "controls"               => "full",
            "category"               => 'Content',
            'tdc_category'           => 'Blocks',
            'file'                   => $file,

            "params"                 => array(
                array(
					"param_name" => "gs_team_shortcode",
					"type" => "dropdown",
					"value" => $this->get_shortcode_list(),
					"heading" => 'Team Shortcode'
                ),
            )
        ));

    }

    public function translate_block_labels() {

        if ( ! class_exists( '\td_api_block' ) ) return;

        $blocks = \td_api_block::get_all();

        // tagDiv refuses changes once a block has been used on the page.
        if ( empty( $blocks['td_gs_team'] ) || ! empty( $blocks['td_gs_team']['used_on_page'] ) ) return;

        $params = $blocks['td_gs_team']['params'];
        $params[0]['heading'] = __( 'Team Shortcode', 'gsteam' );

        \td_api_block::update_key( 'td_gs_team', 'name', __( 'GS Team Members', 'gsteam' ) );
        \td_api_block::update_key( 'td_gs_team', 'params', $params );
    }

    protected function get_shortcode_list() {

        $shortcodes = get_shortcodes();

        if ( !empty($shortcodes) ) {
            return wp_list_pluck( $shortcodes, 'id', 'shortcode_name' );
        }
        
        return [];

    }

}