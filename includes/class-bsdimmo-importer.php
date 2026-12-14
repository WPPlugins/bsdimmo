<?php
/**
 * OpenImmo import: ZIP (XML + images) -> property posts, terms, meta and media attachments,
 * plus the import log shown under Properties > Import.
 *
 * Called by: BSDimmo_Admin (upload), BSDimmo_Metabox (search_meta), add-ons such as BSDimmo Pro (run).
 * Usage: $log = BSDimmo_Importer::run( $path, 'my-export.zip' ); // [ [ level, message ], ... ]
 */

defined( 'ABSPATH' ) || exit;

class BSDimmo_Importer {

	const LOCK      = 'bsdimmo_import_lock';
	const LOG       = 'bsdimmo_import_log';
	const IMAGE_EXT = [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ];

	/** OpenImmo vermarktungsart attribute => term slug (stable across site languages). */
	const VERMARKTUNG = [
		'KAUF'        => 'kauf',
		'MIETE_PACHT' => 'miete',
		'ERBPACHT'    => 'erbpacht',
		'LEASING'     => 'leasing',
	];

	private array $log   = [];
	private array $count = [ 'new' => 0, 'updated' => 0, 'deleted' => 0 ];

	/** Term names for new terms, in the site language. */
	public static function term_labels(): array {
		return [
			'kauf'                         => __( 'Buy', 'bsdimmo' ),
			'miete'                        => __( 'Rent', 'bsdimmo' ),
			'erbpacht'                     => __( 'Ground lease', 'bsdimmo' ),
			'leasing'                      => __( 'Leasing', 'bsdimmo' ),
			'zimmer'                       => __( 'Room', 'bsdimmo' ),
			'wohnung'                      => __( 'Apartment', 'bsdimmo' ),
			'haus'                         => __( 'House', 'bsdimmo' ),
			'grundstueck'                  => __( 'Plot', 'bsdimmo' ),
			'buero-praxen'                 => __( 'Office/Practice', 'bsdimmo' ),
			'einzelhandel'                 => __( 'Retail', 'bsdimmo' ),
			'gastgewerbe'                  => __( 'Hospitality', 'bsdimmo' ),
			'hallen-lager-prod'            => __( 'Hall/Warehouse/Production', 'bsdimmo' ),
			'land-und-forstwirtschaft'     => __( 'Agriculture and forestry', 'bsdimmo' ),
			'parken'                       => __( 'Parking space', 'bsdimmo' ),
			'sonstige'                     => __( 'Other', 'bsdimmo' ),
			'freizeitimmobilie-gewerblich' => __( 'Leisure property', 'bsdimmo' ),
			'zinshaus-renditeobjekt'       => __( 'Investment property', 'bsdimmo' ),
		];
	}

	/** Imports a ZIP and stores the result in the import log. */
	public static function run( string $zip, string $source ): array {
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, Squiz.PHP.DiscouragedFunctions.Discouraged -- big feeds need it; may be disabled on the host
		wp_raise_memory_limit( 'admin' );
		$log = ( new self() )->import_zip( $zip );
		self::save_run( $source, $log );
		return $log;
	}

	/** Keeps the last 20 runs. */
	public static function save_run( string $source, array $log ): void {
		$runs = get_option( self::LOG, [] );
		array_unshift( $runs, [ 'time' => time(), 'source' => $source, 'log' => $log ] );
		update_option( self::LOG, array_slice( $runs, 0, 20 ), false );
	}

	public function import_zip( string $zip ): array {
		if ( ! add_option( self::LOCK, time(), '', false ) ) {
			if ( time() - (int) get_option( self::LOCK ) < 15 * MINUTE_IN_SECONDS ) {
				$this->log( 'error', __( 'Another import is running. Please try again later.', 'bsdimmo' ) );
				return $this->log;
			}
			update_option( self::LOCK, time(), false ); // stale lock from a crashed run
		}

		$dir = trailingslashit( get_temp_dir() ) . 'bsdimmo-' . wp_generate_password( 12, false );
		try {
			if ( $this->extract( $zip, $dir ) ) {
				$this->import_dir( $dir );
			}
		} finally {
			$this->remove_dir( $dir );
			delete_option( self::LOCK );
		}

		/* translators: 1: new, 2: updated, 3: deleted properties */
		$this->log( 'notice', sprintf( __( 'Done: %1$d new, %2$d updated, %3$d deleted.', 'bsdimmo' ), $this->count['new'], $this->count['updated'], $this->count['deleted'] ) );
		return $this->log;
	}

	private function extract( string $zip, string $dir ): bool {
		$archive = new ZipArchive();
		if ( true !== $archive->open( $zip ) ) {
			/* translators: %s: file name */
			$this->log( 'error', sprintf( __( 'Cannot open the ZIP file %s.', 'bsdimmo' ), basename( $zip ) ) );
			return false;
		}
		wp_mkdir_p( $dir );

		for ( $i = 0; $i < $archive->numFiles; $i++ ) {
			$name = (string) $archive->getNameIndex( $i );
			$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			if ( str_ends_with( $name, '/' ) || ! in_array( $ext, [ 'xml', ...self::IMAGE_EXT ], true ) ) {
				continue;
			}
			// basename() flattens the archive and rules out path traversal ("../") via entry names.
			file_put_contents( $dir . '/' . basename( $name ), (string) $archive->getFromIndex( $i ) );
		}
		$archive->close();
		return true;
	}

	private function import_dir( string $dir ): void {
		$files = glob( $dir . '/*.xml' ) ?: [];
		if ( ! $files ) {
			$this->log( 'error', __( 'No XML file found in the ZIP.', 'bsdimmo' ) );
		}
		foreach ( $files as $file ) {
			$this->import_xml( $file, $dir );
		}
	}

	private function import_xml( string $file, string $dir ): void {
		libxml_use_internal_errors( true );
		$xml = simplexml_load_file( $file, null, LIBXML_NONET | LIBXML_NOCDATA );
		if ( false === $xml ) {
			/* translators: %s: file name */
			$this->log( 'error', sprintf( __( 'The XML file %s cannot be read.', 'bsdimmo' ), basename( $file ) ) );
			return;
		}

		$seen = [];
		foreach ( $xml->anbieter as $anbieter ) {
			foreach ( $anbieter->immobilie as $immo ) {
				$nr = $this->objektnr( $immo );
				if ( '' === $nr ) {
					$this->log( 'warning', __( 'Skipped a property without an object number.', 'bsdimmo' ) );
					continue;
				}
				try {
					// Empro sends an empty <aktion/>; empty, NEW, CHANGE and REFERENZ all mean "create or update".
					if ( 'DELETE' === strtoupper( (string) ( $immo->verwaltung_techn->aktion['aktionart'] ?? '' ) ) ) {
						$this->delete( $nr );
						continue;
					}
					$seen[] = $nr;
					$this->upsert( $immo, $nr, $dir );
				} catch ( Throwable $e ) {
					/* translators: 1: object number, 2: error message */
					$this->log( 'error', sprintf( __( 'Property %1$s: %2$s', 'bsdimmo' ), $nr, $e->getMessage() ) );
				}
			}
		}

		// ponytail: VOLL replaces every imported object on the site, assumes one feed per site; scope by anbieter if a site ever gets several feeds.
		if ( 'VOLL' === strtoupper( (string) $xml->uebertragung['umfang'] ) ) {
			foreach ( $this->all_objektnr() as $nr ) {
				if ( ! in_array( $nr, $seen, true ) ) {
					$this->delete( $nr );
				}
			}
		}
	}

	private function upsert( SimpleXMLElement $immo, string $nr, string $dir ): void {
		$ort   = trim( (string) $immo->geo->ort );
		$art   = $this->objektart( $immo );
		$title = trim( (string) $immo->freitexte->objekttitel );
		if ( '' === $title ) {
			$label = self::term_labels()[ $art ] ?? '';
			/* translators: 1: property type, 2: town */
			$title = ( $label && $ort ? sprintf( __( '%1$s in %2$s', 'bsdimmo' ), $label, $ort ) : ( $label ?: $ort ) ) ?: $nr;
		}

		$post_id = $this->find_post( $nr );
		$postarr = [
			'post_type'    => BSDIMMO_POST_TYPE,
			'post_status'  => 'publish',
			'post_title'   => sanitize_text_field( $title ),
			'post_content' => wp_kses_post( trim( (string) $immo->freitexte->objektbeschreibung ) ),
		];
		if ( $post_id ) {
			$postarr['ID'] = $post_id;
		}
		$result = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( esc_html( $result->get_error_message() ) );
		}
		$this->count[ $post_id ? 'updated' : 'new' ]++;
		$post_id = $result;

		$data = self::to_array( $immo );
		$this->set_meta( $post_id, '_bsdimmo_objektnr', $nr );
		$this->set_meta( $post_id, '_bsdimmo_data', $data );
		foreach ( self::search_meta( $data ) as $key => $value ) {
			$this->set_meta( $post_id, $key, $value );
		}

		$tax = BSDimmo_Frontend::TAXONOMIES;
		wp_set_object_terms( $post_id, self::term_ids( $this->vermarktungsarten( $immo ), $tax['vermarktungsart'] ), $tax['vermarktungsart'] );
		wp_set_object_terms( $post_id, self::term_ids( $art ? [ $art ] : [], $tax['objektart'] ), $tax['objektart'] );
		wp_set_object_terms( $post_id, $ort ? [ $ort ] : [], $tax['ort'] );

		$this->sync_images( $post_id, $immo, $dir );
	}

	/** Term IDs for fixed slugs; missing terms are created with the translated name. */
	public static function term_ids( array $slugs, string $taxonomy ): array {
		$ids = [];
		foreach ( $slugs as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				$term = wp_insert_term( self::term_labels()[ $slug ] ?? ucfirst( str_replace( '-', ' ', $slug ) ), $taxonomy, [ 'slug' => $slug ] );
				$term = is_wp_error( $term ) ? null : get_term( $term['term_id'], $taxonomy );
			}
			$term && $ids[] = (int) $term->term_id;
		}
		return $ids;
	}

	/**
	 * Attachments are keyed by file hash (or URL for remote files), so re-sent unchanged
	 * images are reused instead of uploaded again; images no longer in the feed are deleted.
	 */
	private function sync_images( int $post_id, SimpleXMLElement $immo, string $dir ): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$existing = [];
		foreach ( $this->imported_attachments( $post_id ) as $aid ) {
			$existing[ get_post_meta( $aid, '_bsdimmo_key', true ) ] = $aid;
		}

		$kept   = [];
		$bilder = [];
		$thumb  = 0;
		foreach ( $immo->anhaenge->anhang ?? [] as $anhang ) {
			$pfad   = trim( (string) $anhang->daten->pfad );
			$remote = (bool) preg_match( '#^https?://#i', $pfad );
			$file   = basename( (string) wp_parse_url( $pfad, PHP_URL_PATH ) );
			$ext    = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ?: str_replace( 'image/', '', trim( (string) $anhang->format ) ) );
			if ( '' === $pfad || ! in_array( $ext, self::IMAGE_EXT, true ) ) {
				continue; // PDFs and other documents are not imported in this version
			}

			$local = $dir . '/' . $file;
			if ( ! $remote && ! is_file( $local ) ) {
				/* translators: %s: image file name */
				$this->log( 'warning', sprintf( __( 'Image %s is missing in the ZIP.', 'bsdimmo' ), $file ) );
				continue;
			}
			$key = $remote ? 'url:' . $pfad : 'md5:' . md5_file( $local );

			$aid = $kept[ $key ] ?? $existing[ $key ] ?? 0;
			if ( ! $aid ) {
				$tmp = $remote ? download_url( $pfad, 30 ) : wp_tempnam( $file );
				if ( ! $remote && ! is_wp_error( $tmp ) ) {
					copy( $local, $tmp );
				}
				$titel = sanitize_text_field( (string) $anhang->anhangtitel );
				$aid   = is_wp_error( $tmp ) ? $tmp : media_handle_sideload(
					[
						'name'     => sanitize_file_name( pathinfo( $file, PATHINFO_EXTENSION ) ? $file : "{$file}.{$ext}" ),
						'tmp_name' => $tmp,
					],
					$post_id,
					$titel
				);
				if ( is_wp_error( $aid ) ) {
					is_string( $tmp ) && wp_delete_file( $tmp );
					/* translators: 1: image file name, 2: error message */
					$this->log( 'warning', sprintf( __( 'Image %1$s could not be added: %2$s', 'bsdimmo' ), $file, $aid->get_error_message() ) );
					continue;
				}
				update_post_meta( $aid, '_bsdimmo_key', $key );
			}
			$kept[ $key ] = $aid;

			$gruppe   = strtoupper( (string) $anhang['gruppe'] );
			$bilder[] = [ $aid, $gruppe, sanitize_text_field( (string) $anhang->anhangtitel ) ];
			if ( 'TITELBILD' === $gruppe && ! $thumb ) {
				$thumb = $aid;
			}
		}

		foreach ( array_diff( $existing, $kept ) as $aid ) {
			wp_delete_attachment( $aid, true );
		}

		$thumb = $thumb ?: ( $bilder[0][0] ?? 0 );
		$thumb ? set_post_thumbnail( $post_id, $thumb ) : delete_post_thumbnail( $post_id );
		$this->set_meta( $post_id, '_bsdimmo_bilder', $bilder );
	}

	private function delete( string $nr ): void {
		$post_id = $this->find_post( $nr );
		if ( ! $post_id ) {
			return;
		}
		foreach ( $this->imported_attachments( $post_id ) as $aid ) {
			wp_delete_attachment( $aid, true );
		}
		wp_delete_post( $post_id, true );
		$this->count['deleted']++;
	}

	/**
	 * <immobilie> as nested array: attributes under "@name", text of an element with
	 * attributes under "#", repeated elements as a list.
	 */
	public static function to_array( SimpleXMLElement $el ): array|string {
		$out = [];
		foreach ( $el->attributes() as $name => $value ) {
			$out[ '@' . $name ] = (string) $value;
		}
		if ( ! $el->count() ) {
			$text = trim( (string) $el );
			if ( ! $out ) {
				return $text;
			}
			if ( '' !== $text ) {
				$out['#'] = $text;
			}
			return $out;
		}

		$repeated = [];
		foreach ( $el->children() as $name => $child ) {
			$value = self::to_array( $child );
			if ( ! array_key_exists( $name, $out ) ) {
				$out[ $name ] = $value;
			} else {
				if ( ! isset( $repeated[ $name ] ) ) {
					$out[ $name ]      = [ $out[ $name ] ];
					$repeated[ $name ] = true;
				}
				$out[ $name ][] = $value;
			}
		}
		return $out;
	}

	private function objektnr( SimpleXMLElement $immo ): string {
		$techn = $immo->verwaltung_techn;
		return $this->text( $techn->objektnr_extern, $techn->openimmo_obid );
	}

	/** First non-empty text of the given elements (an empty <x/> is truthy in SimpleXML, so ?: won't do). */
	private function text( ?SimpleXMLElement ...$candidates ): string {
		foreach ( $candidates as $el ) {
			$value = trim( (string) $el );
			if ( '' !== $value ) {
				return $value;
			}
		}
		return '';
	}

	/** Term slug of the OpenImmo objektart, e.g. "zinshaus-renditeobjekt". */
	private function objektart( SimpleXMLElement $immo ): string {
		foreach ( $immo->objektkategorie->objektart?->children() ?? [] as $name => $unused ) {
			return str_replace( '_', '-', strtolower( $name ) );
		}
		return '';
	}

	private function vermarktungsarten( SimpleXMLElement $immo ): array {
		$arten = [];
		foreach ( $immo->objektkategorie->vermarktungsart?->attributes() ?? [] as $name => $value ) {
			if ( isset( self::VERMARKTUNG[ $name ] ) && in_array( strtolower( (string) $value ), [ '1', 'true' ], true ) ) {
				$arten[] = self::VERMARKTUNG[ $name ];
			}
		}
		return $arten;
	}

	/**
	 * Flat, queryable copies of what the search filters and sorts on, derived from the object data.
	 * Shared with the "Key facts" box, so manual edits and imports derive them the same way.
	 */
	public static function search_meta( array $data ): array {
		$get    = fn( $path ) => BSDimmo_Frontend::get( $data, $path );
		$number = function ( string ...$paths ) use ( $get ): float|string {
			foreach ( $paths as $path ) {
				if ( (float) $get( $path ) > 0 ) {
					return (float) $get( $path );
				}
			}
			return ''; // e.g. "price on request"
		};
		return [
			'_bsdimmo_preis'         => $number( 'preise.kaufpreis', 'preise.kaltmiete', 'preise.warmmiete' ),
			'_bsdimmo_zimmer'        => $number( 'flaechen.anzahl_zimmer' ),
			'_bsdimmo_flaeche'       => $number( 'flaechen.wohnflaeche', 'flaechen.nutzflaeche', 'flaechen.gesamtflaeche', 'flaechen.grundstuecksflaeche' ),
			'_bsdimmo_plz'           => $get( 'geo.plz' ),
			'_bsdimmo_kontakt_email' => sanitize_email( $get( 'kontaktperson.email_direkt' ) ?: $get( 'kontaktperson.email_zentrale' ) ),
		];
	}

	private function set_meta( int $post_id, string $key, mixed $value ): void {
		if ( '' === $value || [] === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		}
	}

	private function find_post( string $nr ): int {
		$ids = get_posts(
			[
				'post_type'   => BSDIMMO_POST_TYPE,
				'post_status' => 'any',
				'meta_key'    => '_bsdimmo_objektnr', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- the object number is the only link between feed and post
				'meta_value'  => $nr, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'fields'      => 'ids',
				'numberposts' => 1,
			]
		);
		return (int) ( $ids[0] ?? 0 );
	}

	private function all_objektnr(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one column for all objects during a VOLL import; nothing to cache
		return $wpdb->get_col(
			$wpdb->prepare(
				"SELECT pm.meta_value FROM {$wpdb->postmeta} pm
				 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = '_bsdimmo_objektnr' AND p.post_type = %s",
				BSDIMMO_POST_TYPE
			)
		);
	}

	/** Only attachments this importer created; media added by hand stays untouched. */
	private function imported_attachments( int $post_id ): array {
		return get_posts(
			[
				'post_type'   => 'attachment',
				'post_parent' => $post_id,
				'post_status' => 'any',
				'meta_key'    => '_bsdimmo_key', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- only attachments of one post
				'fields'      => 'ids',
				'numberposts' => -1,
			]
		);
	}

	private function remove_dir( string $dir ): void {
		foreach ( glob( $dir . '/*' ) ?: [] as $file ) {
			wp_delete_file( $file );
		}
		is_dir( $dir ) && rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- our own empty temp dir; WP_Filesystem may need credentials in cron
	}

	private function log( string $level, string $message ): void {
		$this->log[] = [ $level, $message ];
	}
}
