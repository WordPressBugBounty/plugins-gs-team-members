<?php

namespace GSTEAM;

/**
 * Protect direct access
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Flatsome UX Builder: adds a "GS Team Members" element that inserts [gsteam id="…"].
 */
class Integration_Flatsome {

	private static $_instance = null;

	public static function get_instance() {
		if ( is_null( self::$_instance ) ) {
			self::$_instance = new self();
		}
		return self::$_instance;
	}

	public function __construct() {
		add_action( 'ux_builder_setup', [ $this, 'register_element' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_preview_scripts' ], 20 );
	}

	/**
	 * UX Builder adds elements to its preview after the page has loaded, so start
	 * each new team as it appears instead of waiting for the page load.
	 */
	public function enqueue_preview_scripts() {

		if ( ! function_exists( 'ux_builder_is_iframe' ) || ! ux_builder_is_iframe() ) return;

		plugin()->scripts->wp_enqueue_style_all( 'public', [ 'gs-team-divi-public' ] );
		plugin()->scripts->wp_enqueue_script_all( 'public' );
		add_fs_script( 'gs-team-public' );

		wp_add_inline_script( 'gs-team-public', "(function(){var t;new MutationObserver(function(){if(!document.querySelector('.gs_team_area.gs_team_loading'))return;clearTimeout(t);t=setTimeout(function(){jQuery(window).trigger('gsteam:scripts:reprocess');},150);}).observe(document.body,{childList:true,subtree:true});})();" );
	}

	public function register_element() {

		if ( ! function_exists( 'add_ux_builder_shortcode' ) ) return;

		$shortcodes = $this->get_shortcode_list();
		$default_id = (string) key( $shortcodes );

		add_ux_builder_shortcode( 'gsteam', [
			'name'      => __( 'GS Team Members', 'gsteam' ),
			'category'  => __( 'Content', 'gsteam' ),
			'thumbnail' => GSTEAM_PLUGIN_URI . '/assets/img/icon.svg',
			// A new element starts with a shortcode picked, not an empty [gsteam].
			'presets'   => [
				[
					'name'    => __( 'Default', 'gsteam' ),
					'content' => $default_id ? sprintf( '[gsteam id="%d"]', absint( $default_id ) ) : '[gsteam]'
				]
			],
			'options'   => [
				'id' => [
					'type'    => 'select',
					'heading' => __( 'Select Shortcode', 'gsteam' ),
					// UX Builder leaves an option out of the shortcode when it equals the
					// default, so the default must be empty or [gsteam] would lose its id.
					'default' => '',
					'options' => [ '' => __( '— Select a shortcode —', 'gsteam' ) ] + $shortcodes
				]
			]
		] );
	}

	protected function get_shortcode_list() {

		$shortcodes = get_shortcodes();

		if ( empty( $shortcodes ) ) return [];

		return wp_list_pluck( $shortcodes, 'shortcode_name', 'id' );
	}
}
