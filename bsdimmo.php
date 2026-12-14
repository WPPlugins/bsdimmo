<?php
/**
 * Plugin Name:       BSDimmo
 * Plugin URI:        https://immo.bluestonedesign.de/
 * Description:       Imports OpenImmo real estate exports and shows them as a searchable property list with detail pages.
 * Version:           0.3.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            BlueStoneDesign
 * Author URI:        https://bluestonedesign.de/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bsdimmo
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'BSDIMMO_FILE', __FILE__ );
define( 'BSDIMMO_DIR', plugin_dir_path( __FILE__ ) );
define( 'BSDIMMO_URL', plugin_dir_url( __FILE__ ) );
define( 'BSDIMMO_POST_TYPE', 'bsdimmo_immobilie' );

require BSDIMMO_DIR . 'includes/class-bsdimmo-importer.php';
require BSDIMMO_DIR . 'includes/class-bsdimmo-frontend.php';
require BSDIMMO_DIR . 'includes/class-bsdimmo-blocks.php';

BSDimmo_Frontend::init();
BSDimmo_Blocks::init(); // not admin-only: blocks render on the frontend

if ( is_admin() ) {
	require BSDIMMO_DIR . 'includes/class-bsdimmo-admin.php';
	require BSDIMMO_DIR . 'includes/class-bsdimmo-metabox.php';
	BSDimmo_Admin::init();
	BSDimmo_Metabox::init();
}

/*
 * Post meta written by BSDimmo_Importer on each property:
 *   _bsdimmo_objektnr      verwaltung_techn/objektnr_extern (fallback openimmo_obid), key for update/delete
 *   _bsdimmo_preis         kaufpreis, else kaltmiete/warmmiete (numeric, filter + sort)
 *   _bsdimmo_zimmer        anzahl_zimmer (numeric)
 *   _bsdimmo_flaeche       wohnflaeche, else nutzflaeche/gesamtflaeche/grundstuecksflaeche (numeric)
 *   _bsdimmo_plz           geo/plz
 *   _bsdimmo_kontakt_email kontaktperson/email_direkt, else email_zentrale
 *   _bsdimmo_bilder        [ [ id, gruppe, titel ], ... ] in feed order
 *   _bsdimmo_data          complete <immobilie> node as array (see BSDimmo_Importer::to_array), rendered by the detail page
 */

// Loads the bundled de_DE / de_DE_formal files; language packs from translate.wordpress.org take precedence
// once they exist (they need a fully approved translation first, so the bundled German bridges the gap).
// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
add_action( 'init', fn() => load_plugin_textdomain( 'bsdimmo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ), 0 );
add_action( 'init', 'bsdimmo_register_types' );

function bsdimmo_register_types(): void {
	register_post_type(
		BSDIMMO_POST_TYPE,
		[
			'labels'       => [
				'name'          => __( 'Properties', 'bsdimmo' ),
				'singular_name' => __( 'Property', 'bsdimmo' ),
				'add_new_item'  => __( 'Add New Property', 'bsdimmo' ),
				'edit_item'     => __( 'Edit Property', 'bsdimmo' ),
				'view_item'     => __( 'View Property', 'bsdimmo' ),
				'search_items'  => __( 'Search Properties', 'bsdimmo' ),
				'not_found'     => __( 'No properties found', 'bsdimmo' ),
				'all_items'     => __( 'All Properties', 'bsdimmo' ),
			],
			'public'       => true,
			'has_archive'  => true,
			'show_in_rest' => true,
			'supports'     => [ 'title', 'editor', 'thumbnail' ],
			'menu_icon'    => 'dashicons-building',
			'rewrite'      => [ 'slug' => 'immobilien', 'with_front' => false ],
		]
	);

	$labels = [
		'vermarktungsart' => [ __( 'Marketing Types', 'bsdimmo' ), __( 'Marketing Type', 'bsdimmo' ) ],
		'objektart'       => [ __( 'Property Types', 'bsdimmo' ), __( 'Property Type', 'bsdimmo' ) ],
		'ort'             => [ __( 'Locations', 'bsdimmo' ), __( 'Location', 'bsdimmo' ) ],
	];
	foreach ( BSDimmo_Frontend::TAXONOMIES as $param => $taxonomy ) {
		register_taxonomy(
			$taxonomy,
			BSDIMMO_POST_TYPE,
			[
				'labels'            => [ 'name' => $labels[ $param ][0], 'singular_name' => $labels[ $param ][1] ],
				'public'            => true,
				'hierarchical'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => [ 'slug' => 'immobilien-' . $param, 'with_front' => false ],
			]
		);
	}
}

register_activation_hook(
	__FILE__,
	function () {
		bsdimmo_register_types();
		flush_rewrite_rules();
	}
);

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
