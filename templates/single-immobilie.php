<?php
/**
 * Immobilie detail page: theme header/footer around templates/detail.php.
 * Override: copy to yourtheme/bsdimmo/single-immobilie.php (or only bsdimmo/detail.php for the content).
 */

defined( 'ABSPATH' ) || exit;

BSDimmo_Frontend::header();

while ( have_posts() ) {
	the_post();
	BSDimmo_Frontend::render_detail();
}

BSDimmo_Frontend::footer();
