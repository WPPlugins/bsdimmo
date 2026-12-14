<?php
/**
 * Block editor elements: "Property list", "Property teaser" and "Property search".
 * All three are rendered on the server by BSDimmo_Frontend (same markup as /immobilien/), so the
 * editor script only adds the sidebar settings and a live preview — no build step needed.
 *
 * Called by: bsdimmo.php (BSDimmo_Blocks::init()).
 */

defined( 'ABSPATH' ) || exit;

class BSDimmo_Blocks {

	public static function init(): void {
		add_action( 'init', [ __CLASS__, 'register' ], 20 ); // after BSDimmo_Frontend::register_assets()
		add_action( 'enqueue_block_editor_assets', [ __CLASS__, 'editor_data' ] );
	}

	public static function register(): void {
		wp_register_script(
			'bsdimmo-blocks',
			BSDIMMO_URL . 'assets/blocks.js',
			[ 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ],
			(string) filemtime( BSDIMMO_DIR . 'assets/blocks.js' ),
			true
		);
		wp_set_script_translations( 'bsdimmo-blocks', 'bsdimmo', BSDIMMO_DIR . 'languages' );

		$common  = [
			'api_version'           => 3,
			'category'              => 'widgets',
			'icon'                  => 'building',
			'keywords'              => [ 'immobilien', 'openimmo', 'real estate' ],
			'editor_script_handles' => [ 'bsdimmo-blocks' ],
			'style_handles'         => [ 'bsdimmo' ],
			'supports'              => [ 'html' => false, 'align' => [ 'wide', 'full' ] ],
		];
		$filters = [
			'vermarktungsart' => [ 'type' => 'string', 'default' => '' ],
			'objektart'       => [ 'type' => 'string', 'default' => '' ],
			'ort'             => [ 'type' => 'string', 'default' => '' ],
		];

		register_block_type(
			'bsdimmo/liste',
			$common + [
				'title'           => __( 'Property list', 'bsdimmo' ),
				'description'     => __( 'Properties with search and pagination; optionally pre-filtered.', 'bsdimmo' ),
				'attributes'      => $filters + [
					'anzahl' => [ 'type' => 'number', 'default' => 12 ],
					'suche'  => [ 'type' => 'boolean', 'default' => true ],
				],
				'render_callback' => fn( $atts ) => self::wrap( BSDimmo_Frontend::list_html( $atts ) ),
			]
		);
		register_block_type(
			'bsdimmo/teaser',
			$common + [
				'title'           => __( 'Property teaser', 'bsdimmo' ),
				'description'     => __( 'The newest properties as cards, e.g. for the home page.', 'bsdimmo' ),
				'attributes'      => $filters + [ 'anzahl' => [ 'type' => 'number', 'default' => 3 ] ],
				'render_callback' => fn( $atts ) => self::wrap( BSDimmo_Frontend::list_html( [ 'mode' => 'teaser' ] + $atts ) ),
			]
		);
		register_block_type(
			'bsdimmo/suche',
			$common + [
				'title'           => __( 'Property search', 'bsdimmo' ),
				'description'     => __( 'Search form that opens the property overview.', 'bsdimmo' ),
				'render_callback' => fn() => self::wrap( BSDimmo_Frontend::search_html() ),
			]
		);
	}

	/** Terms for the preset selects in the block sidebar, keyed by block attribute. */
	public static function editor_data(): void {
		$terms = [];
		foreach ( BSDimmo_Frontend::TAXONOMIES as $param => $taxonomy ) {
			$found = get_terms( [ 'taxonomy' => $taxonomy, 'hide_empty' => false ] );
			foreach ( is_wp_error( $found ) ? [] : $found as $term ) {
				$terms[ $param ][] = [ 'label' => $term->name, 'value' => $term->slug ];
			}
		}
		wp_add_inline_script( 'bsdimmo-blocks', 'window.bsdimmoTerms = ' . wp_json_encode( $terms ) . ';', 'before' );
	}

	/** Block wrapper (alignment classes etc.) around the shared markup. */
	private static function wrap( string $html ): string {
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}
}
