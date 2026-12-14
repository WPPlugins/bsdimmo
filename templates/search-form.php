<?php
/**
 * Search form. Included by list.php and by BSDimmo_Frontend::search_html() (search block).
 * Override: copy to yourtheme/bsdimmo/search-form.php.
 *
 * @var array       $input  Current search values (GET, or the block's preset filters).
 * @var string|null $action Form target; default: this page (shortcode/block) or the /immobilien/ archive.
 */

defined( 'ABSPATH' ) || exit;

// Included inside BSDimmo_Frontend methods, so these are locals, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$f      = BSDimmo_Frontend::class;
$tax    = $f::TAXONOMIES;
$action = $action ?? ( is_singular() ? get_permalink() : get_post_type_archive_link( BSDIMMO_POST_TYPE ) );
// On a term archive reached via the menu (e.g. /immobilien-vermarktungsart/miete/) that term is the
// active filter: preselect it, so searching from there keeps it instead of jumping back to "All".
$term  = is_tax( array_values( $tax ) ) ? get_queried_object() : null;
$value = fn( $key ) => sanitize_text_field( $input[ $key ] ?? ( $term && ( $tax[ $key ] ?? '' ) === $term->taxonomy ? $term->slug : '' ) );
?>
<form class="bsdimmo-search" method="get" action="<?php echo esc_url( $action ); ?>">
	<div class="bsdimmo-search__head">
		<span class="bsdimmo-eyebrow"><?php esc_html_e( 'Refine search', 'bsdimmo' ); ?></span>
		<a class="bsdimmo-search__reset" href="<?php echo esc_url( $action ); ?>"><?php esc_html_e( 'Reset', 'bsdimmo' ); ?></a>
	</div>
	<div class="bsdimmo-search__grid">
		<?php $terms = get_terms( [ 'taxonomy' => $tax['vermarktungsart'], 'hide_empty' => true ] ); ?>
		<?php if ( $terms && ! is_wp_error( $terms ) && count( $terms ) > 1 ) : ?>
			<fieldset class="bsdimmo-field">
				<legend class="bsdimmo-label"><?php esc_html_e( 'Marketing', 'bsdimmo' ); ?></legend>
				<div class="bsdimmo-toggle">
					<label><input type="radio" name="vermarktungsart" value="" <?php checked( '', $value( 'vermarktungsart' ) ); ?>><span><?php esc_html_e( 'All', 'bsdimmo' ); ?></span></label>
					<?php foreach ( $terms as $option ) : ?>
						<label><input type="radio" name="vermarktungsart" value="<?php echo esc_attr( $option->slug ); ?>" <?php checked( $option->slug, $value( 'vermarktungsart' ) ); ?>><span><?php echo esc_html( $option->name ); ?></span></label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endif; ?>

		<?php
		$selects = [
			'objektart' => [ __( 'Property type', 'bsdimmo' ), __( 'All property types', 'bsdimmo' ) ],
			'ort'       => [ __( 'Location', 'bsdimmo' ), __( 'All locations', 'bsdimmo' ) ],
		];
		?>
		<?php foreach ( $selects as $param => [ $label, $all ] ) : ?>
			<?php $terms = get_terms( [ 'taxonomy' => $tax[ $param ], 'hide_empty' => true ] ); ?>
			<label class="bsdimmo-field">
				<span class="bsdimmo-label"><?php echo esc_html( $label ); ?></span>
				<select name="<?php echo esc_attr( $param ); ?>">
					<option value=""><?php echo esc_html( $all ); ?></option>
					<?php foreach ( is_wp_error( $terms ) ? [] : $terms as $option ) : ?>
						<option value="<?php echo esc_attr( $option->slug ); ?>" <?php selected( $option->slug, $value( $param ) ); ?>><?php echo esc_html( $option->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>

		<label class="bsdimmo-field">
			<span class="bsdimmo-label"><?php esc_html_e( 'Sort by', 'bsdimmo' ); ?></span>
			<select name="sort">
				<?php foreach ( $f::sort_options() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $value( 'sort' ) ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>

		<label class="bsdimmo-field">
			<span class="bsdimmo-label"><?php esc_html_e( 'Rooms from', 'bsdimmo' ); ?></span>
			<select name="zimmer_min">
				<option value=""><?php esc_html_e( 'any', 'bsdimmo' ); ?></option>
				<?php foreach ( [ 1, 2, 3, 4, 5 ] as $rooms ) : ?>
					<option value="<?php echo (int) $rooms; ?>" <?php selected( (string) $rooms, $value( 'zimmer_min' ) ); ?>><?php echo (int) $rooms; ?>+</option>
				<?php endforeach; ?>
			</select>
		</label>

		<label class="bsdimmo-field">
			<span class="bsdimmo-label"><?php esc_html_e( 'Price up to (€)', 'bsdimmo' ); ?></span>
			<input type="number" name="preis_max" min="0" step="any" inputmode="numeric" placeholder="<?php esc_attr_e( 'any', 'bsdimmo' ); ?>" value="<?php echo esc_attr( $value( 'preis_max' ) ); ?>">
		</label>

		<label class="bsdimmo-field">
			<span class="bsdimmo-label"><?php esc_html_e( 'Area from (m²)', 'bsdimmo' ); ?></span>
			<input type="number" name="flaeche_min" min="0" step="any" inputmode="numeric" placeholder="<?php esc_attr_e( 'any', 'bsdimmo' ); ?>" value="<?php echo esc_attr( $value( 'flaeche_min' ) ); ?>">
		</label>

		<button type="submit" class="bsdimmo-button bsdimmo-button--accent"><?php esc_html_e( 'Show properties', 'bsdimmo' ); ?> &rarr;</button>
	</div>
</form>
