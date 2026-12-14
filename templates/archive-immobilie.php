<?php
/**
 * Property list page (/immobilien/ and the marketing type/property type/location archives).
 * Override: copy to yourtheme/bsdimmo/archive-immobilie.php.
 */

defined( 'ABSPATH' ) || exit;

BSDimmo_Frontend::header();
?>
<main id="main" class="bsdimmo-main">
	<header class="bsdimmo-page-head">
		<span class="bsdimmo-eyebrow"><?php esc_html_e( 'Current offers', 'bsdimmo' ); ?></span>
		<h1 class="bsdimmo-page-head__title"><?php echo is_tax() ? esc_html( single_term_title( '', false ) ) : esc_html__( 'Properties', 'bsdimmo' ); ?></h1>
	</header>
	<?php BSDimmo_Frontend::render_list( $GLOBALS['wp_query'] ); ?>
</main>
<?php
BSDimmo_Frontend::footer();
