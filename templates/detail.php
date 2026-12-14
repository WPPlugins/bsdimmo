<?php
/**
 * Property detail markup for the current post: gallery, key facts, texts, equipment, energy
 * certificate, price sidebar and contact person; add-ons hook in below it via "bsdimmo_detail_after".
 * Used by single-immobilie.php.
 * Override: copy to yourtheme/bsdimmo/detail.php.
 */

defined( 'ABSPATH' ) || exit;

// Included inside BSDimmo_Frontend::render_detail(), so these are locals, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$f = BSDimmo_Frontend::class;

$id     = get_the_ID();
$data   = $f::data( $id );
$get    = fn( $path ) => $f::get( $data, $path );
$bilder = (array) get_post_meta( $id, '_bsdimmo_bilder', true );
$bilder = array_values( array_filter( $bilder, fn( $b ) => is_array( $b ) && wp_attachment_is_image( $b[0] ) ) );
[ $price_label, $price ] = $f::price( $data );

// Key facts under the title.
$living     = (float) $get( 'flaechen.wohnflaeche' ) > 0;
$area_label = $living ? __( 'Living area', 'bsdimmo' ) : __( 'Area', 'bsdimmo' );
$facts      = array_filter(
	[
		__( 'Rooms', 'bsdimmo' )      => $get( 'flaechen.anzahl_zimmer' ) ? $f::number( $get( 'flaechen.anzahl_zimmer' ) ) : '',
		$area_label                   => get_post_meta( $id, '_bsdimmo_flaeche', true ) ? $f::number( get_post_meta( $id, '_bsdimmo_flaeche', true ), 'm²' ) : '',
		__( 'Plot', 'bsdimmo' )       => (float) $get( 'flaechen.grundstuecksflaeche' ) > 0 && $living ? $f::number( $get( 'flaechen.grundstuecksflaeche' ), 'm²' ) : '',
		__( 'Year built', 'bsdimmo' ) => $get( 'zustand_angaben.baujahr' ),
	]
);

// Sidebar rows below the headline price.
$money = fn( $path ) => (float) $get( $path ) > 0 ? $f::money( $get( $path ) ) : '';
$etage = '';
if ( '' !== $get( 'geo.etage' ) ) {
	/* translators: %d: floor number */
	$etage = 0 === (int) $get( 'geo.etage' ) ? __( 'Ground floor', 'bsdimmo' ) : sprintf( __( 'Floor %d', 'bsdimmo' ), (int) $get( 'geo.etage' ) );
	if ( $get( 'geo.anzahl_etagen' ) ) {
		/* translators: 1: floor, 2: number of floors in the building */
		$etage = sprintf( __( '%1$s of %2$s', 'bsdimmo' ), $etage, $get( 'geo.anzahl_etagen' ) );
	}
}
$rows = array_filter(
	[
		__( 'Service charges', 'bsdimmo' ) => $money( 'preise.nebenkosten' ),
		__( 'Heating costs', 'bsdimmo' )   => $money( 'preise.heizkosten' ),
		__( 'Total rent', 'bsdimmo' )      => __( 'Total rent', 'bsdimmo' ) === $price_label ? '' : $money( 'preise.warmmiete' ),
		/* translators: %s: amount per month */
		__( 'Maintenance fee', 'bsdimmo' ) => $money( 'preise.hausgeld' ) ? sprintf( __( '%s / month', 'bsdimmo' ), $money( 'preise.hausgeld' ) ) : '',
		__( 'Deposit', 'bsdimmo' )         => $money( 'preise.kaution' ) ?: $get( 'preise.kaution_text' ),
		__( 'Floor', 'bsdimmo' )           => $etage,
		__( 'Available from', 'bsdimmo' )  => $f::date( $get( 'verwaltung_objekt.verfuegbar_ab' ) ?: $get( 'verwaltung_objekt.abdatum' ) ),
		__( 'Commission', 'bsdimmo' )      => $get( 'preise.aussen_courtage' ),
		__( 'Object no.', 'bsdimmo' )      => $get( 'verwaltung_techn.objektnr_extern' ),
	]
);

// Energy certificate tiles.
$epass  = 'zustand_angaben.energiepass.';
$types  = [ 'BEDARF' => __( 'Energy demand certificate', 'bsdimmo' ), 'VERBRAUCH' => __( 'Energy consumption certificate', 'bsdimmo' ) ];
$kwh    = $get( $epass . 'endenergiebedarf' ) ?: $get( $epass . 'energieverbrauchkennwert' );
$energy = array_filter(
	[
		__( 'Certificate type', 'bsdimmo' ) => $types[ strtoupper( $get( $epass . 'epart' ) ) ] ?? $get( $epass . 'epart' ),
		__( 'Final energy', 'bsdimmo' )     => $kwh ? $f::number( $kwh, 'kWh/(m²·a)' ) : '',
		__( 'Efficiency class', 'bsdimmo' ) => $get( $epass . 'wertklasse' ),
		__( 'Energy source', 'bsdimmo' )    => ucfirst( strtolower( $get( $epass . 'primaerenergietraeger' ) ) ),
		__( 'Valid until', 'bsdimmo' )      => $f::date( $get( $epass . 'gueltig_bis' ) ),
	]
);

$texts = array_filter(
	[
		__( 'Features in detail', 'bsdimmo' ) => $get( 'freitexte.ausstatt_beschr' ),
		__( 'Neighbourhood', 'bsdimmo' )      => $get( 'freitexte.lage' ),
		__( 'Other information', 'bsdimmo' )  => $get( 'freitexte.sonstige_angaben' ),
	]
);

$features = $f::features( $data );
$person   = trim( $get( 'kontaktperson.vorname' ) . ' ' . $get( 'kontaktperson.name' ) );
$phone    = $get( 'kontaktperson.tel_durchw' ) ?: ( $get( 'kontaktperson.tel_zentrale' ) ?: $get( 'kontaktperson.tel_handy' ) );
$email    = get_post_meta( $id, '_bsdimmo_kontakt_email', true );
?>
<main id="main" class="bsdimmo-main">
	<article class="bsdimmo bsdimmo-detail">

		<?php if ( $bilder ) : ?>
			<div class="bsdimmo-gallery" data-bsdimmo-gallery>
				<div class="bsdimmo-gallery__stage">
					<?php foreach ( $bilder as $i => [ $aid, $gruppe, $titel ] ) : ?>
						<figure class="bsdimmo-gallery__slide" <?php echo $i ? 'hidden' : ''; ?>>
							<?php echo wp_get_attachment_image( $aid, 'large', false, [ 'alt' => $titel ?: get_the_title(), 'loading' => $i ? 'lazy' : 'eager' ] ); ?>
							<?php if ( $titel ) : ?>
								<figcaption><?php echo esc_html( $titel ); ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>
					<?php if ( count( $bilder ) > 1 ) : ?>
						<button type="button" class="bsdimmo-gallery__nav bsdimmo-gallery__nav--prev" data-step="-1" aria-label="<?php esc_attr_e( 'Previous image', 'bsdimmo' ); ?>">&lsaquo;</button>
						<button type="button" class="bsdimmo-gallery__nav bsdimmo-gallery__nav--next" data-step="1" aria-label="<?php esc_attr_e( 'Next image', 'bsdimmo' ); ?>">&rsaquo;</button>
						<span class="bsdimmo-gallery__count"><span data-current>1</span> / <?php echo count( $bilder ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( count( $bilder ) > 1 ) : ?>
					<div class="bsdimmo-gallery__thumbs">
						<?php foreach ( $bilder as $i => [ $aid ] ) : ?>
							<?php /* translators: %d: image number */ ?>
							<button type="button" data-index="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Image %d', 'bsdimmo' ), $i + 1 ) ); ?>" <?php echo $i ? '' : 'aria-current="true"'; ?>>
								<?php echo wp_get_attachment_image( $aid, 'thumbnail', false, [ 'alt' => '' ] ); ?>
							</button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<header class="bsdimmo-detail__head">
			<div class="bsdimmo-chips bsdimmo-chips--static">
				<?php foreach ( $f::marketing_chips( $id ) as $chip ) : ?>
					<span class="bsdimmo-chip bsdimmo-chip--dark"><?php echo esc_html( $chip ); ?></span>
				<?php endforeach; ?>
				<?php if ( $f::terms( $id, 'objektart' ) ) : ?>
					<span class="bsdimmo-chip bsdimmo-chip--outline"><?php echo esc_html( $f::terms( $id, 'objektart' ) ); ?></span>
				<?php endif; ?>
			</div>
			<h1 class="bsdimmo-detail__title"><?php the_title(); ?></h1>
			<p class="bsdimmo-detail__place"><?php echo esc_html( $f::address( $data ) ); ?></p>
			<?php if ( $facts ) : ?>
				<dl class="bsdimmo-facts">
					<?php foreach ( $facts as $label => $fact ) : ?>
						<div><dd><?php echo esc_html( $fact ); ?></dd><dt><?php echo esc_html( $label ); ?></dt></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</header>

		<div class="bsdimmo-detail__layout">
			<div class="bsdimmo-detail__content">
				<?php if ( get_the_content() ) : ?>
					<section class="bsdimmo-section">
						<h2><?php esc_html_e( 'Description', 'bsdimmo' ); ?></h2>
						<?php the_content(); ?>
					</section>
				<?php endif; ?>

				<?php if ( $features ) : ?>
					<section class="bsdimmo-section">
						<h2><?php esc_html_e( 'Features', 'bsdimmo' ); ?></h2>
						<ul class="bsdimmo-checklist">
							<?php foreach ( $features as $feature ) : ?>
								<li><?php echo esc_html( $feature ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php foreach ( $texts as $heading => $text ) : ?>
					<section class="bsdimmo-section">
						<h2><?php echo esc_html( $heading ); ?></h2>
						<?php echo wpautop( esc_html( $text ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped before wpautop ?>
					</section>
				<?php endforeach; ?>

				<?php if ( $energy ) : ?>
					<section class="bsdimmo-section">
						<h2><?php esc_html_e( 'Energy certificate', 'bsdimmo' ); ?></h2>
						<dl class="bsdimmo-tiles">
							<?php foreach ( $energy as $label => $value ) : ?>
								<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>
			</div>

			<aside class="bsdimmo-detail__aside">
				<div class="bsdimmo-pricebox">
					<div class="bsdimmo-pricebox__main">
						<span class="bsdimmo-label"><?php echo esc_html( $price_label ); ?></span>
						<strong><?php echo esc_html( $price ); ?></strong>
					</div>
					<?php if ( $rows ) : ?>
						<dl class="bsdimmo-pricebox__rows">
							<?php foreach ( $rows as $label => $value ) : ?>
								<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
							<?php endforeach; ?>
						</dl>
					<?php endif; ?>
					<?php if ( has_action( 'bsdimmo_detail_after' ) ) : // jumps to the enquiry form an add-on prints there ?>
						<a class="bsdimmo-button" href="#bsdimmo-kontakt"><?php esc_html_e( 'Request a viewing', 'bsdimmo' ); ?> &rarr;</a>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
						<?php /* translators: %s: phone number */ ?>
						<a class="bsdimmo-button bsdimmo-button--ghost" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( sprintf( __( 'Call: %s', 'bsdimmo' ), $phone ) ); ?></a>
					<?php endif; ?>
				</div>

				<?php if ( $person || $email || $phone ) : ?>
					<div class="bsdimmo-contact">
						<span class="bsdimmo-eyebrow"><?php esc_html_e( 'Your contact person', 'bsdimmo' ); ?></span>
						<div class="bsdimmo-contact__person">
							<?php if ( $person ) : ?>
								<span class="bsdimmo-contact__avatar" aria-hidden="true"><?php echo esc_html( mb_substr( $get( 'kontaktperson.vorname' ), 0, 1 ) . mb_substr( $get( 'kontaktperson.name' ), 0, 1 ) ); ?></span>
							<?php endif; ?>
							<div>
								<?php if ( $person ) : ?>
									<strong><?php echo esc_html( trim( $get( 'kontaktperson.titel' ) . ' ' . $person ) ); ?></strong>
								<?php endif; ?>
								<?php if ( $get( 'kontaktperson.firma' ) ) : ?>
									<span><?php echo esc_html( $get( 'kontaktperson.firma' ) ); ?></span>
								<?php endif; ?>
								<?php if ( $phone ) : ?>
									<a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a>
								<?php endif; ?>
								<?php if ( $email ) : ?>
									<a href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				<?php endif; ?>

				<a class="bsdimmo-back" href="<?php echo esc_url( get_post_type_archive_link( BSDIMMO_POST_TYPE ) ); ?>">&larr; <?php esc_html_e( 'Back to overview', 'bsdimmo' ); ?></a>
			</aside>
		</div>

		<?php
		/**
		 * Fires below the detail layout, e.g. for an enquiry form from an add-on.
		 *
		 * @param int    $id     Property post ID.
		 * @param string $person Name of the contact person (may be empty).
		 */
		do_action( 'bsdimmo_detail_after', $id, $person );
		?>
	</article>
</main>
