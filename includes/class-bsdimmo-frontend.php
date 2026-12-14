<?php
/**
 * Frontend: list (archive + [bsdimmo_liste] shortcode) and detail page, search filters,
 * theme shell for block and classic themes, and the data helpers the templates use.
 *
 * Called by: bsdimmo.php (BSDimmo_Frontend::init()); templates/*.php use the static helpers.
 */

defined( 'ABSPATH' ) || exit;

class BSDimmo_Frontend {

	/** Search form / shortcode / block parameter => taxonomy. The short parameter names keep URLs readable. */
	const TAXONOMIES = [
		'vermarktungsart' => 'bsdimmo_vermarktung',
		'objektart'       => 'bsdimmo_objektart',
		'ort'             => 'bsdimmo_ort',
	];

	/** Ausstattung children that aren't yes/no features. */
	const NOT_FEATURES = [ 'befeuerung', 'ausricht_balkon_terrasse', 'ausstatt_kategorie', 'breitband_zugang', 'dachform', 'bauweise', 'ausbaustufe', 'energietyp', 'stromanschlusswert', 'hallenhoehe', 'user_defined_simplefield', 'user_defined_anyfield', 'user_defined_extend' ];

	public static function sort_options(): array {
		return [
			'neu'        => __( 'Newest first', 'bsdimmo' ),
			'preis_auf'  => __( 'Price ascending', 'bsdimmo' ),
			'preis_ab'   => __( 'Price descending', 'bsdimmo' ),
			'flaeche_ab' => __( 'Largest area', 'bsdimmo' ),
		];
	}

	/** Ausstattung element / attribute names => label; unknown ones are humanised from the name. */
	public static function feature_labels(): array {
		return [
			'EBK'               => __( 'Fitted kitchen', 'bsdimmo' ),
			'wg_geeignet'       => __( 'Suitable for flat sharing', 'bsdimmo' ),
			'gaestewc'          => __( 'Guest toilet', 'bsdimmo' ),
			'unterkellert'      => __( 'Cellar', 'bsdimmo' ),
			'fahrstuhl'         => __( 'Lift', 'bsdimmo' ),
			'gartennutzung'     => __( 'Garden use', 'bsdimmo' ),
			'barrierefrei'      => __( 'Barrier-free', 'bsdimmo' ),
			'rollstuhlgerecht'  => __( 'Wheelchair accessible', 'bsdimmo' ),
			'kamin'             => __( 'Fireplace', 'bsdimmo' ),
			'klimatisiert'      => __( 'Air conditioning', 'bsdimmo' ),
			'wintergarten'      => __( 'Conservatory', 'bsdimmo' ),
			'abstellraum'       => __( 'Storage room', 'bsdimmo' ),
			'fahrradraum'       => __( 'Bicycle room', 'bsdimmo' ),
			'wasch_trockenraum' => __( 'Laundry/drying room', 'bsdimmo' ),
			'kabel_sat_tv'      => __( 'Cable/satellite TV', 'bsdimmo' ),
			'teekueche'         => __( 'Kitchenette', 'bsdimmo' ),
			'moebliert'         => __( 'Furnished', 'bsdimmo' ),
			'denkmalgeschuetzt' => __( 'Listed building', 'bsdimmo' ),
			'ZENTRAL'           => __( 'Central heating', 'bsdimmo' ),
			'FUSSBODEN'         => __( 'Underfloor heating', 'bsdimmo' ),
			'FERN'              => __( 'District heating', 'bsdimmo' ),
			'ETAGE'             => __( 'Self-contained heating', 'bsdimmo' ),
			'TIEFGARAGE'        => __( 'Underground parking', 'bsdimmo' ),
			'GARAGE'            => __( 'Garage', 'bsdimmo' ),
			'CARPORT'           => __( 'Carport', 'bsdimmo' ),
			'FREIPLATZ'         => __( 'Parking space', 'bsdimmo' ),
			'OFFEN'             => __( 'Open kitchen', 'bsdimmo' ),
			'PANTRY'            => __( 'Pantry kitchen', 'bsdimmo' ),
			'PERSONEN'          => __( 'Passenger lift', 'bsdimmo' ),
			'LASTEN'            => __( 'Goods lift', 'bsdimmo' ),
			'WANNE'             => __( 'Bathtub', 'bsdimmo' ),
			'DUSCHE'            => __( 'Shower', 'bsdimmo' ),
			'FENSTER'           => __( 'Bathroom with window', 'bsdimmo' ),
			'FLIESEN'           => __( 'Tiles', 'bsdimmo' ),
			'PARKETT'           => __( 'Parquet', 'bsdimmo' ),
			'LAMINAT'           => __( 'Laminate', 'bsdimmo' ),
			'DIELEN'            => __( 'Floorboards', 'bsdimmo' ),
		];
	}

	public static function init(): void {
		add_filter( 'template_include', [ __CLASS__, 'template' ] );
		add_action( 'pre_get_posts', [ __CLASS__, 'filter_main_query' ], 999 ); // after themes that set posts_per_page
		add_filter( 'astra_blog_post_per_page_exclusions', fn( $types ) => [ ...$types, BSDIMMO_POST_TYPE ] ); // Astra resets it later, in parse_tax_query
		add_action( 'init', [ __CLASS__, 'register_assets' ] ); // on init so blocks can reference the style in the editor too
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		add_shortcode( 'bsdimmo_liste', [ __CLASS__, 'shortcode' ] );
	}

	public static function is_bsdimmo_page(): bool {
		return is_post_type_archive( BSDIMMO_POST_TYPE ) || is_tax( array_values( self::TAXONOMIES ) ) || is_singular( BSDIMMO_POST_TYPE );
	}

	/** Theme can override with bsdimmo/archive-immobilie.php or bsdimmo/single-immobilie.php. */
	public static function template( string $template ): string {
		if ( ! self::is_bsdimmo_page() ) {
			return $template;
		}
		$name = is_singular( BSDIMMO_POST_TYPE ) ? 'single-immobilie.php' : 'archive-immobilie.php';
		return locate_template( 'bsdimmo/' . $name ) ?: BSDIMMO_DIR . 'templates/' . $name;
	}

	public static function register_assets(): void {
		// filemtime as version: browsers pick up changed assets after every plugin update.
		wp_register_style( 'bsdimmo', BSDIMMO_URL . 'assets/bsdimmo.css', [], (string) filemtime( BSDIMMO_DIR . 'assets/bsdimmo.css' ) );
		wp_register_script( 'bsdimmo', BSDIMMO_URL . 'assets/bsdimmo.js', [], (string) filemtime( BSDIMMO_DIR . 'assets/bsdimmo.js' ), [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}

	public static function enqueue_assets(): void {
		if ( self::is_bsdimmo_page() ) {
			wp_enqueue_style( 'bsdimmo' );
			wp_enqueue_script( 'bsdimmo' );
		}
	}

	public static function filter_main_query( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && ( $query->is_post_type_archive( BSDIMMO_POST_TYPE ) || $query->is_tax( array_values( self::TAXONOMIES ) ) ) ) {
			foreach ( self::query_args( $_GET ) as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification -- public search form
				$query->set( $key, $value );
			}
		}
	}

	/** [bsdimmo_liste vermarktungsart="kauf" objektart="wohnung" ort="" anzahl="12" suche="1"] */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( [ 'vermarktungsart' => '', 'objektart' => '', 'ort' => '', 'anzahl' => 12, 'suche' => 1 ], $atts );
		return self::list_html( [ 'suche' => filter_var( $atts['suche'], FILTER_VALIDATE_BOOLEAN ) ] + $atts );
	}

	/**
	 * List for the shortcode and the list/teaser blocks.
	 * vermarktungsart/objektart/ort preset the filter (visitors can change it in the search form);
	 * mode "teaser" shows cards only: no search, count or pagination, plus a link to the full list.
	 */
	public static function list_html( array $atts ): string {
		wp_enqueue_style( 'bsdimmo' );
		$teaser  = 'teaser' === ( $atts['mode'] ?? 'liste' );
		$presets = array_filter( array_map( 'sanitize_title', array_intersect_key( $atts, self::TAXONOMIES ) ) );
		$input   = $teaser ? $presets : wp_unslash( $_GET ) + $presets; // phpcs:ignore WordPress.Security.NonceVerification -- public search form

		$args                   = self::query_args( $input );
		$args['posts_per_page'] = max( 1, min( 48, (int) ( $atts['anzahl'] ?? 12 ) ) );
		$args['paged']          = $teaser ? 1 : max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
		$query                  = new WP_Query( [ 'post_type' => BSDIMMO_POST_TYPE ] + $args );

		ob_start();
		self::render_list(
			$query,
			[
				'input'      => $input,
				'search'     => ! $teaser && ! empty( $atts['suche'] ),
				'head'       => ! $teaser,
				'pagination' => ! $teaser,
				'more'       => $teaser ? add_query_arg( $presets, get_post_type_archive_link( BSDIMMO_POST_TYPE ) ) : '',
			]
		);
		wp_reset_postdata();
		return ob_get_clean();
	}

	/** Search form on its own (search block); it always searches the /immobilien/ archive. */
	public static function search_html(): string {
		wp_enqueue_style( 'bsdimmo' );
		$input  = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification -- public search form
		$action = get_post_type_archive_link( BSDIMMO_POST_TYPE );
		ob_start();
		echo '<div class="bsdimmo">';
		include locate_template( 'bsdimmo/search-form.php' ) ?: BSDIMMO_DIR . 'templates/search-form.php';
		echo '</div>';
		return ob_get_clean();
	}

	/** Search form values -> WP_Query args. Unknown values are ignored. */
	public static function query_args( array $input ): array {
		// phpcs:ignore WordPress.DB.SlowDBQuery -- filtering by marketing type/property type/location and price/area/rooms is the search itself
		$args = [ 'posts_per_page' => 12, 'tax_query' => [], 'meta_query' => [] ];

		foreach ( self::TAXONOMIES as $param => $taxonomy ) {
			$slug = sanitize_title( wp_unslash( $input[ $param ] ?? '' ) );
			if ( $slug ) {
				$args['tax_query'][] = [ 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $slug ];
			}
		}

		$numbers = [
			'zimmer_min'  => [ '_bsdimmo_zimmer', '>=' ],
			'flaeche_min' => [ '_bsdimmo_flaeche', '>=' ],
			'preis_max'   => [ '_bsdimmo_preis', '<=' ],
		];
		foreach ( $numbers as $field => [ $key, $compare ] ) {
			$value = (float) ( $input[ $field ] ?? 0 );
			if ( $value > 0 ) {
				$args['meta_query'][] = [ 'key' => $key, 'value' => $value, 'compare' => $compare, 'type' => 'DECIMAL(12,2)' ];
			}
		}

		$sort = $input['sort'] ?? '';
		if ( in_array( $sort, [ 'preis_auf', 'preis_ab', 'flaeche_ab' ], true ) ) {
			$key = 'flaeche_ab' === $sort ? '_bsdimmo_flaeche' : '_bsdimmo_preis';
			// EXISTS / NOT EXISTS pair keeps objects without a value ("price on request") in the result.
			$args['meta_query'][] = [
				'relation'   => 'OR',
				'sort_value' => [ 'key' => $key, 'compare' => 'EXISTS', 'type' => 'DECIMAL(12,2)' ],
				[ 'key' => $key, 'compare' => 'NOT EXISTS' ],
			];
			$args['orderby'] = [ 'sort_value' => 'preis_auf' === $sort ? 'ASC' : 'DESC', 'date' => 'DESC' ];
		}
		return $args;
	}

	/** Partials are included inside these methods, so their variables stay local. Theme copies in bsdimmo/ win. */
	public static function render_list( WP_Query $query, array $opts = [] ): void {
		$opts += [
			'input'      => wp_unslash( $_GET ), // phpcs:ignore WordPress.Security.NonceVerification -- public search form
			'search'     => true,
			'head'       => true,
			'pagination' => true,
			'more'       => '',
		];
		include locate_template( 'bsdimmo/list.php' ) ?: BSDIMMO_DIR . 'templates/list.php';
	}

	/** Detail markup for the current post (inside the loop). */
	public static function render_detail(): void {
		include locate_template( 'bsdimmo/detail.php' ) ?: BSDIMMO_DIR . 'templates/detail.php';
	}

	/** Block themes have no header.php: render their header/footer template parts around our markup. */
	public static function header(): void {
		if ( ! wp_is_block_theme() ) {
			get_header();
			return;
		}
		ob_start();
		block_template_part( 'header' ); // rendered before wp_head so its block styles land in <head>
		$header = ob_get_clean();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<header class="wp-block-template-part"><?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput -- core-rendered blocks ?></header>
		<?php
	}

	public static function footer(): void {
		if ( ! wp_is_block_theme() ) {
			get_footer();
			return;
		}
		?>
<footer class="wp-block-template-part"><?php block_template_part( 'footer' ); ?></footer>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/* ---------- data helpers for templates ---------- */

	public static function data( int $post_id ): array {
		return (array) get_post_meta( $post_id, '_bsdimmo_data', true );
	}

	/** Text at a dot path ("preise.kaufpreis"); elements with attributes yield their "#" text. */
	public static function get( array $data, string $path ): string {
		$value = $data;
		foreach ( explode( '.', $path ) as $key ) {
			if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
				return '';
			}
			$value = $value[ $key ];
		}
		if ( is_array( $value ) ) {
			$value = $value['#'] ?? ( is_string( $value[0] ?? null ) ? $value[0] : '' );
		}
		return trim( (string) $value );
	}

	public static function is_true( string $value ): bool {
		return in_array( strtolower( $value ), [ '1', 'true', 'ja' ], true );
	}

	/** "459.000 €" / "1.999,50 €" (separators follow the site language); decimals only when present. */
	public static function money( string|float $value ): string {
		return self::number( $value, '€' );
	}

	public static function number( string|float $value, string $unit = '' ): string {
		$value = (float) $value;
		return number_format_i18n( $value, floor( $value ) == $value ? 0 : 2 ) . ( $unit ? ' ' . $unit : '' ); // phpcs:ignore Universal.Operators.StrictComparisons
	}

	/** OpenImmo xs:date "2026-08-15" in the site's date format; free text ("sofort", "nach Vereinbarung") passes through. */
	public static function date( string $value ): string {
		return preg_match( '/^\d{4}-\d{2}-\d{2}/', $value ) ? date_i18n( get_option( 'date_format' ), strtotime( substr( $value, 0, 10 ) ) ) : $value;
	}

	/** "For sale" / "For rent" chip text per marketing type term. */
	public static function marketing_chips( int $post_id ): array {
		$map   = [ 'kauf' => __( 'For sale', 'bsdimmo' ), 'miete' => __( 'For rent', 'bsdimmo' ) ];
		$terms = get_the_terms( $post_id, self::TAXONOMIES['vermarktungsart'] );
		return $terms && ! is_wp_error( $terms ) ? array_map( fn( $t ) => $map[ $t->slug ] ?? $t->name, $terms ) : [];
	}

	/** [ label, formatted price ] for the headline price, matching the importer's _bsdimmo_preis choice. */
	public static function price( array $data ): array {
		$labels = [
			'kaufpreis' => __( 'Purchase price', 'bsdimmo' ),
			'kaltmiete' => __( 'Net rent', 'bsdimmo' ),
			'warmmiete' => __( 'Total rent', 'bsdimmo' ),
		];
		foreach ( $labels as $key => $label ) {
			if ( (float) self::get( $data, "preise.{$key}" ) > 0 ) {
				return [ $label, self::money( self::get( $data, "preise.{$key}" ) ) ];
			}
		}
		return [ __( 'Price', 'bsdimmo' ), __( 'on request', 'bsdimmo' ) ];
	}

	/** "Straße 1, 04107 Leipzig" when the address may be published, else "04107 Leipzig". */
	public static function address( array $data ): string {
		$ort = trim( self::get( $data, 'geo.plz' ) . ' ' . self::get( $data, 'geo.ort' ) );
		if ( self::is_true( self::get( $data, 'verwaltung_objekt.objektadresse_freigeben' ) ) && self::get( $data, 'geo.strasse' ) ) {
			return trim( self::get( $data, 'geo.strasse' ) . ' ' . self::get( $data, 'geo.hausnummer' ) ) . ', ' . $ort;
		}
		return $ort;
	}

	/** Yes/no equipment as labels, e.g. [ "Fitted kitchen", "Parquet", "Balcony" ]. */
	public static function features( array $data ): array {
		$labels = [];
		foreach ( (array) ( $data['ausstattung'] ?? [] ) as $name => $value ) {
			if ( in_array( $name, self::NOT_FEATURES, true ) ) {
				continue;
			}
			if ( is_array( $value ) ) {
				foreach ( $value as $attribute => $flag ) {
					if ( str_starts_with( (string) $attribute, '@' ) && is_string( $flag ) && self::is_true( $flag ) ) {
						$labels[] = self::label( substr( $attribute, 1 ) );
					}
				}
				if ( 'unterkellert' === $name && in_array( strtoupper( $value['@keller'] ?? '' ), [ 'JA', 'TEIL' ], true ) ) {
					$labels[] = self::label( 'unterkellert' );
				}
			} elseif ( self::is_true( $value ) ) {
				$labels[] = self::label( $name );
			}
		}
		if ( (float) self::get( $data, 'flaechen.anzahl_balkone' ) > 0 || (float) self::get( $data, 'flaechen.anzahl_balkon_terrassen' ) > 0 ) {
			$labels[] = __( 'Balcony', 'bsdimmo' );
		}
		if ( (float) self::get( $data, 'flaechen.anzahl_terrassen' ) > 0 ) {
			$labels[] = __( 'Terrace', 'bsdimmo' );
		}
		if ( self::is_true( self::get( $data, 'verwaltung_objekt.denkmalgeschuetzt' ) ) ) {
			$labels[] = self::label( 'denkmalgeschuetzt' );
		}
		return array_values( array_unique( $labels ) );
	}

	private static function label( string $name ): string {
		return self::feature_labels()[ $name ] ?? ucfirst( str_replace( '_', ' ', strtolower( $name ) ) );
	}

	/** Term names of a post, comma separated; $taxonomy may be a parameter name ("objektart"). */
	public static function terms( int $post_id, string $taxonomy ): string {
		$terms = get_the_terms( $post_id, self::TAXONOMIES[ $taxonomy ] ?? $taxonomy );
		return $terms && ! is_wp_error( $terms ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '';
	}
}
