<?php
/**
 * "Key facts" box on the property edit screen (block and classic editor): edits the key values
 * inside _bsdimmo_data and re-derives the search meta. The next import of the same object
 * overwrites these edits — the box says so.
 *
 * Called by: bsdimmo.php (BSDimmo_Metabox::init() in admin requests).
 */

defined( 'ABSPATH' ) || exit;

class BSDimmo_Metabox {

	/** Group => [ data path => [ label, type ] ]. Types: number, text, email, date, check, select:A|B. */
	public static function fields(): array {
		return [
			__( 'Prices', 'bsdimmo' )            => [
				'preise.kaufpreis'       => [ __( 'Purchase price (€)', 'bsdimmo' ), 'number' ],
				'preise.kaltmiete'       => [ __( 'Net rent (€)', 'bsdimmo' ), 'number' ],
				'preise.warmmiete'       => [ __( 'Total rent (€)', 'bsdimmo' ), 'number' ],
				'preise.nebenkosten'     => [ __( 'Service charges (€)', 'bsdimmo' ), 'number' ],
				'preise.heizkosten'      => [ __( 'Heating costs (€)', 'bsdimmo' ), 'number' ],
				'preise.hausgeld'        => [ __( 'Maintenance fee (€/month)', 'bsdimmo' ), 'number' ],
				'preise.kaution'         => [ __( 'Deposit (€)', 'bsdimmo' ), 'number' ],
				'preise.aussen_courtage' => [ __( 'Commission', 'bsdimmo' ), 'text' ],
			],
			__( 'Areas & property', 'bsdimmo' )  => [
				'flaechen.wohnflaeche'            => [ __( 'Living area (m²)', 'bsdimmo' ), 'number' ],
				'flaechen.nutzflaeche'            => [ __( 'Usable area (m²)', 'bsdimmo' ), 'number' ],
				'flaechen.grundstuecksflaeche'    => [ __( 'Plot (m²)', 'bsdimmo' ), 'number' ],
				'flaechen.anzahl_zimmer'          => [ __( 'Rooms', 'bsdimmo' ), 'number' ],
				'flaechen.anzahl_balkone'         => [ __( 'Balconies', 'bsdimmo' ), 'number' ],
				'zustand_angaben.baujahr'         => [ __( 'Year built', 'bsdimmo' ), 'text' ],
				'geo.etage'                       => [ __( 'Floor (0 = ground floor)', 'bsdimmo' ), 'text' ],
				'geo.anzahl_etagen'               => [ __( 'Floors in the building', 'bsdimmo' ), 'text' ],
				'verwaltung_objekt.verfuegbar_ab' => [ __( 'Available from', 'bsdimmo' ), 'text' ],
			],
			__( 'Address', 'bsdimmo' )           => [
				'geo.strasse'                               => [ __( 'Street', 'bsdimmo' ), 'text' ],
				'geo.hausnummer'                            => [ __( 'House number', 'bsdimmo' ), 'text' ],
				'geo.plz'                                   => [ __( 'Postcode', 'bsdimmo' ), 'text' ],
				'geo.ort'                                   => [ __( 'Town', 'bsdimmo' ), 'text' ],
				'verwaltung_objekt.objektadresse_freigeben' => [ __( 'Show the address on the website', 'bsdimmo' ), 'check' ],
			],
			__( 'Contact person', 'bsdimmo' )    => [
				'kontaktperson.vorname'      => [ __( 'First name', 'bsdimmo' ), 'text' ],
				'kontaktperson.name'         => [ __( 'Last name', 'bsdimmo' ), 'text' ],
				'kontaktperson.firma'        => [ __( 'Company', 'bsdimmo' ), 'text' ],
				'kontaktperson.tel_durchw'   => [ __( 'Phone', 'bsdimmo' ), 'text' ],
				'kontaktperson.email_direkt' => [ __( 'Email (recipient of enquiries)', 'bsdimmo' ), 'email' ],
			],
			__( 'Energy certificate', 'bsdimmo' ) => [
				'zustand_angaben.energiepass.epart'                    => [ __( 'Certificate type', 'bsdimmo' ), 'select:BEDARF|VERBRAUCH' ],
				'zustand_angaben.energiepass.endenergiebedarf'         => [ __( 'Final energy demand (kWh/(m²·a))', 'bsdimmo' ), 'number' ],
				'zustand_angaben.energiepass.energieverbrauchkennwert' => [ __( 'Energy consumption (kWh/(m²·a))', 'bsdimmo' ), 'number' ],
				'zustand_angaben.energiepass.wertklasse'               => [ __( 'Efficiency class', 'bsdimmo' ), 'text' ],
				'zustand_angaben.energiepass.primaerenergietraeger'    => [ __( 'Energy source', 'bsdimmo' ), 'text' ],
				'zustand_angaben.energiepass.gueltig_bis'              => [ __( 'Valid until', 'bsdimmo' ), 'date' ],
			],
		];
	}

	/** Labels of the select options (OpenImmo values). */
	public static function option_labels(): array {
		return [
			'BEDARF'    => __( 'Energy demand certificate', 'bsdimmo' ),
			'VERBRAUCH' => __( 'Energy consumption certificate', 'bsdimmo' ),
		];
	}

	public static function init(): void {
		add_action( 'add_meta_boxes_' . BSDIMMO_POST_TYPE, [ __CLASS__, 'register' ] );
		add_action( 'save_post_' . BSDIMMO_POST_TYPE, [ __CLASS__, 'save' ] );
	}

	public static function register(): void {
		add_meta_box( 'bsdimmo-eckdaten', __( 'Key facts', 'bsdimmo' ), [ __CLASS__, 'render' ], BSDIMMO_POST_TYPE, 'normal', 'high' );
	}

	public static function render( WP_Post $post ): void {
		$data = BSDimmo_Frontend::data( $post->ID );
		$nr   = get_post_meta( $post->ID, '_bsdimmo_objektnr', true );
		wp_nonce_field( 'bsdimmo_eckdaten', 'bsdimmo_eckdaten_nonce' );
		?>
		<?php if ( $nr ) : ?>
			<p class="description" style="margin:8px 0 16px;padding:8px 12px;background:#fcf9e8;border-left:4px solid #dba617">
				<?php
				/* translators: %s: object number */
				printf( esc_html__( 'Imported from your real estate software (object no. %s). Changes made here apply until the next import of this property overwrites them. To change data permanently, edit it in your real estate software.', 'bsdimmo' ), '<strong>' . esc_html( $nr ) . '</strong>' );
				?>
			</p>
		<?php endif; ?>
		<?php foreach ( self::fields() as $group => $fields ) : ?>
			<h4 style="margin:16px 0 4px"><?php echo esc_html( $group ); ?></h4>
			<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px 16px">
				<?php foreach ( $fields as $path => [ $label, $type ] ) : ?>
					<?php
					$name  = 'bsdimmo_eckdaten[' . $path . ']';
					$id    = 'bsdimmo-' . str_replace( '.', '-', $path );
					$value = BSDimmo_Frontend::get( $data, $path );
					?>
					<?php if ( 'check' === $type ) : ?>
						<label style="align-self:end;padding-bottom:6px">
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="false">
							<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="true" <?php checked( BSDimmo_Frontend::is_true( $value ) ); ?>>
							<?php echo esc_html( $label ); ?>
						</label>
					<?php else : ?>
						<label for="<?php echo esc_attr( $id ); ?>" style="display:flex;flex-direction:column;gap:2px">
							<span><?php echo esc_html( $label ); ?></span>
							<?php if ( str_starts_with( $type, 'select:' ) ) : ?>
								<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
									<option value="">–</option>
									<?php foreach ( explode( '|', substr( $type, 7 ) ) as $option ) : ?>
										<option value="<?php echo esc_attr( $option ); ?>" <?php selected( strtoupper( $value ), $option ); ?>><?php echo esc_html( self::option_labels()[ $option ] ?? $option ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php else : ?>
								<input type="<?php echo esc_attr( 'number' === $type ? 'text' : $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"
									value="<?php echo esc_attr( 'date' === $type ? substr( $value, 0, 10 ) : $value ); ?>" <?php echo 'number' === $type ? 'inputmode="decimal"' : ''; ?> class="widefat">
							<?php endif; ?>
						</label>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		<p class="description" style="margin-top:12px"><?php esc_html_e( 'Set the marketing type and property type in the sidebar, the description in the content area.', 'bsdimmo' ); ?></p>
		<?php
	}

	public static function save( int $post_id ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! isset( $_POST['bsdimmo_eckdaten_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( $_POST['bsdimmo_eckdaten_nonce'] ), 'bsdimmo_eckdaten' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = wp_unslash( (array) ( $_POST['bsdimmo_eckdaten'] ?? [] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in apply()
		$data  = self::apply( BSDimmo_Frontend::data( $post_id ), $input );

		update_post_meta( $post_id, '_bsdimmo_data', wp_slash( $data ) );
		foreach ( BSDimmo_Importer::search_meta( $data ) as $key => $value ) {
			'' === $value ? delete_post_meta( $post_id, $key ) : update_post_meta( $post_id, $key, $value );
		}
		$ort = BSDimmo_Frontend::get( $data, 'geo.ort' );
		wp_set_object_terms( $post_id, $ort ? [ $ort ] : [], BSDimmo_Frontend::TAXONOMIES['ort'] );
	}

	/** Writes the submitted fields into the object data (only known fields, each sanitized by type). */
	public static function apply( array $data, array $input ): array {
		foreach ( self::fields() as $fields ) {
			foreach ( $fields as $path => [ , $type ] ) {
				if ( array_key_exists( $path, $input ) ) {
					self::set( $data, $path, self::clean( (string) $input[ $path ], $type ) );
				}
			}
		}
		return $data;
	}

	/** "240.000" / "1.999,50" / "1999.5" -> "240000" / "1999.50" / "1999.5" (OpenImmo decimals use a dot). */
	public static function number( string $value ): string {
		$value = str_replace( [ ' ', '€' ], '', trim( $value ) );
		if ( str_contains( $value, ',' ) ) {
			$value = str_replace( [ '.', ',' ], [ '', '.' ], $value );
		} elseif ( preg_match( '/^\d{1,3}(\.\d{3})+$/', $value ) ) {
			$value = str_replace( '.', '', $value ); // German thousands separators
		}
		return is_numeric( $value ) ? $value : '';
	}

	private static function clean( string $value, string $type ): string {
		return match ( true ) {
			'number' === $type => self::number( $value ),
			'email' === $type  => sanitize_email( $value ),
			'check' === $type  => 'true' === $value ? 'true' : 'false',
			'date' === $type   => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '',
			str_starts_with( $type, 'select:' ) => in_array( $value, explode( '|', substr( $type, 7 ) ), true ) ? $value : '',
			default            => sanitize_text_field( $value ),
		};
	}

	/** Sets a dot path, keeping attributes of elements that have them (their text lives under "#"). */
	private static function set( array &$data, string $path, string $value ): void {
		$keys = explode( '.', $path );
		$last = array_pop( $keys );
		$node = &$data;
		foreach ( $keys as $key ) {
			if ( ! isset( $node[ $key ] ) || ! is_array( $node[ $key ] ) ) {
				$node[ $key ] = [];
			}
			$node = &$node[ $key ];
		}
		if ( is_array( $node[ $last ] ?? null ) && ! array_is_list( $node[ $last ] ) ) {
			$node[ $last ]['#'] = $value;
		} else {
			$node[ $last ] = $value;
		}
	}
}
