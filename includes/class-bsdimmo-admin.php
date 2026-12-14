<?php
/**
 * Backend pages "Properties > Import" (ZIP upload, import log) and "Properties > Settings"
 * (only present when an add-on adds fields through the "bsdimmo_settings_fields" action).
 *
 * Add-ons extend the import page through the "bsdimmo_import_page" action (BSDimmo Pro adds the FTP import there).
 *
 * Called by: bsdimmo.php (BSDimmo_Admin::init() in admin requests).
 */

defined( 'ABSPATH' ) || exit;

class BSDimmo_Admin {

	const PAGE = 'bsdimmo-import';

	public static function init(): void {
		add_action(
			'admin_menu',
			function () {
				$parent = 'edit.php?post_type=' . BSDIMMO_POST_TYPE;
				add_submenu_page( $parent, __( 'Import', 'bsdimmo' ), __( 'Import', 'bsdimmo' ), 'manage_options', self::PAGE, [ __CLASS__, 'render' ] );
				// The settings page is filled by add-ons through "bsdimmo_settings_fields"; without one there is nothing to show.
				if ( has_action( 'bsdimmo_settings_fields' ) ) {
					add_submenu_page( $parent, __( 'Settings', 'bsdimmo' ), __( 'Settings', 'bsdimmo' ), 'manage_options', 'bsdimmo-settings', [ __CLASS__, 'render_settings' ] );
				}
			}
		);
		add_action( 'admin_post_bsdimmo_upload', [ __CLASS__, 'upload' ] );
	}

	/** URL of the import page; add-ons redirect back to it after their actions. */
	public static function page_url(): string {
		return admin_url( 'edit.php?post_type=' . BSDIMMO_POST_TYPE . '&page=' . self::PAGE );
	}

	public static function render_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Settings', 'bsdimmo' ); ?></h1>
			<?php settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'bsdimmo' ); ?>
				<?php
				/** Add-ons print their settings sections here (group "bsdimmo", see register_setting()). */
				do_action( 'bsdimmo_settings_fields' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public static function upload(): void {
		self::guard( 'bsdimmo_upload' );
		$file = $_FILES['bsdimmo_zip'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing -- nonce checked in guard(), file checked below
		$name = sanitize_file_name( $file['name'] ?? '' );

		if ( ! $file || UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$too_big = in_array( $file['error'] ?? 0, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true );
			BSDimmo_Importer::save_run( $name ?: __( 'Upload', 'bsdimmo' ), [ [ 'error', $too_big ? __( 'The file is too large for the upload. Ask your host to raise the upload limit.', 'bsdimmo' ) : __( 'The upload failed.', 'bsdimmo' ) ] ] );
		} elseif ( ! preg_match( '/\.zip$/i', $name ) ) {
			BSDimmo_Importer::save_run( $name, [ [ 'error', __( 'Please upload a ZIP file (OpenImmo export).', 'bsdimmo' ) ] ] );
		} else {
			BSDimmo_Importer::run( $file['tmp_name'], $name );
		}
		wp_safe_redirect( self::page_url() );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$runs   = get_option( BSDimmo_Importer::LOG, [] );
		$colors = [ 'error' => '#d63638', 'warning' => '#dba617', 'notice' => '#50575e' ];
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import', 'bsdimmo' ); ?></h1>

			<h2><?php esc_html_e( 'Upload OpenImmo ZIP', 'bsdimmo' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="bsdimmo_upload">
				<?php wp_nonce_field( 'bsdimmo_upload' ); ?>
				<input type="file" name="bsdimmo_zip" accept=".zip" required>
				<?php submit_button( __( 'Import', 'bsdimmo' ), 'primary', 'submit', false ); ?>
				<p class="description">
					<?php
					/* translators: %s: maximum upload size, e.g. "64 MB" */
					printf( esc_html__( 'Maximum file size: %s.', 'bsdimmo' ), esc_html( size_format( wp_max_upload_size() ) ) );
					?>
				</p>
			</form>

			<?php if ( has_action( 'bsdimmo_import_page' ) ) : ?>
				<?php do_action( 'bsdimmo_import_page' ); ?>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Automatic import via FTP from your real estate software is available in BSDimmo Pro.', 'bsdimmo' ); ?></p>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Log', 'bsdimmo' ); ?></h2>
			<?php if ( ! $runs ) : ?>
				<p><?php esc_html_e( 'No imports yet.', 'bsdimmo' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $runs as $i => $run ) : ?>
				<?php $failed = in_array( 'error', array_column( $run['log'], 0 ), true ); ?>
				<details <?php echo 0 === $i ? 'open' : ''; ?> style="margin-bottom:8px">
					<summary>
						<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $run['time'] ) . ' · ' . $run['source'] ); ?>
						<?php if ( $failed ) : ?>
							<strong style="color:#d63638">· <?php esc_html_e( 'Error', 'bsdimmo' ); ?></strong>
						<?php endif; ?>
					</summary>
					<ul style="margin:6px 0 0 18px">
						<?php foreach ( $run['log'] as [ $level, $message ] ) : ?>
							<li style="color:<?php echo esc_attr( $colors[ $level ] ?? '' ); ?>"><?php echo esc_html( $message ); ?></li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private static function guard( string $action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'bsdimmo' ), 403 );
		}
		check_admin_referer( $action );
	}
}
