<?php
/**
 * Search form + result grid. Used by archive-immobilie.php, the list/teaser blocks and the
 * [bsdimmo_liste] shortcode. Override: copy to yourtheme/bsdimmo/list.php.
 *
 * @var WP_Query $query
 * @var array    $opts  input (search values), search, head, pagination (bool), more (URL or '').
 */

defined( 'ABSPATH' ) || exit;

// Included inside BSDimmo_Frontend::render_list(), so these are locals, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$f     = BSDimmo_Frontend::class;
$input = $opts['input'];
$total = (int) $query->found_posts;
?>
<div class="bsdimmo">
	<?php
	if ( $opts['search'] ) {
		include locate_template( 'bsdimmo/search-form.php' ) ?: BSDIMMO_DIR . 'templates/search-form.php';
	}
	?>

	<?php if ( $opts['head'] ) : ?>
		<div class="bsdimmo-results-head">
			<h2 class="bsdimmo-results-head__count">
				<?php
				/* translators: %s: number of properties found */
				echo esc_html( sprintf( _n( '%s property', '%s properties', $total, 'bsdimmo' ), number_format_i18n( $total ) ) );
				?>
			</h2>
		</div>
	<?php endif; ?>

	<?php if ( ! $query->have_posts() ) : ?>
		<p class="bsdimmo-empty"><?php esc_html_e( 'We currently have no properties matching your search. Please broaden your search criteria.', 'bsdimmo' ); ?></p>
	<?php else : ?>
		<div class="bsdimmo-grid">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				$id                      = get_the_ID();
				$data                    = $f::data( $id );
				[ $price_label, $price ] = $f::price( $data );
				$features                = $f::features( $data );
				$area                    = get_post_meta( $id, '_bsdimmo_flaeche', true );
				$rooms                   = get_post_meta( $id, '_bsdimmo_zimmer', true );
				$art                     = $f::terms( $id, 'objektart' );
				?>
				<article class="bsdimmo-card">
					<a class="bsdimmo-card__link" href="<?php the_permalink(); ?>">
						<div class="bsdimmo-card__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium_large', [ 'class' => 'bsdimmo-card__img', 'alt' => '' ] ); ?>
							<?php else : ?>
								<div class="bsdimmo-card__img bsdimmo-placeholder" aria-hidden="true"></div>
							<?php endif; ?>
							<div class="bsdimmo-chips">
								<?php foreach ( $f::marketing_chips( $id ) as $chip ) : ?>
									<span class="bsdimmo-chip bsdimmo-chip--dark"><?php echo esc_html( $chip ); ?></span>
								<?php endforeach; ?>
								<?php if ( $art ) : ?>
									<span class="bsdimmo-chip"><?php echo esc_html( $art ); ?></span>
								<?php endif; ?>
							</div>
							<div class="bsdimmo-card__price"><strong><?php echo esc_html( $price ); ?></strong> <span><?php echo esc_html( $price_label ); ?></span></div>
						</div>
						<div class="bsdimmo-card__body">
							<p class="bsdimmo-card__place"><?php echo esc_html( $f::address( $data ) ); ?></p>
							<h3 class="bsdimmo-card__title"><?php the_title(); ?></h3>
							<dl class="bsdimmo-card__facts">
								<?php if ( $rooms ) : ?>
									<div><dt><?php esc_html_e( 'Rooms', 'bsdimmo' ); ?></dt><dd><?php echo esc_html( $f::number( $rooms ) ); ?></dd></div>
								<?php endif; ?>
								<?php if ( $area ) : ?>
									<div><dt><?php esc_html_e( 'Area', 'bsdimmo' ); ?></dt><dd><?php echo esc_html( $f::number( $area, 'm²' ) ); ?></dd></div>
								<?php endif; ?>
							</dl>
							<?php if ( $features ) : ?>
								<ul class="bsdimmo-tags">
									<?php foreach ( array_slice( $features, 0, 3 ) as $feature ) : ?>
										<li><?php echo esc_html( $feature ); ?></li>
									<?php endforeach; ?>
									<?php if ( count( $features ) > 3 ) : ?>
										<li>+<?php echo count( $features ) - 3; ?></li>
									<?php endif; ?>
								</ul>
							<?php endif; ?>
						</div>
					</a>
				</article>
			<?php endwhile; ?>
		</div>

		<?php if ( $opts['pagination'] ) : ?>
			<nav class="bsdimmo-pagination" aria-label="<?php esc_attr_e( 'Pages', 'bsdimmo' ); ?>">
				<?php
				echo paginate_links( // phpcs:ignore WordPress.Security.EscapeOutput -- core markup
					[
						'total'     => $query->max_num_pages,
						'current'   => max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) ),
						'prev_text' => '&larr;',
						'next_text' => '&rarr;',
					]
				);
				?>
			</nav>
		<?php endif; ?>

		<?php if ( $opts['more'] ) : ?>
			<p class="bsdimmo-more"><a class="bsdimmo-button bsdimmo-button--ghost" href="<?php echo esc_url( $opts['more'] ); ?>"><?php esc_html_e( 'View all properties', 'bsdimmo' ); ?> &rarr;</a></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
