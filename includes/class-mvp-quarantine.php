<?php
/**
 * Quarantine: moves media files (including all sizes) into a locked
 * folder so you can test whether anything is missing – before deleting permanently.
 *
 * The media library entry (database) is kept.
 *
 * Several media library IDs can point to the same file (duplicates). They form
 * a group: the files are moved once (with the "primary" entry), all
 * members count as quarantined and are restored
 * or deleted together.
 *
 * Meta per member (`_mvp_quarantine`):
 *   time    – Zeitstempel
 *   primary – ID where the files are located (missing for data from 1.1.0–1.2.1 = the entry itself)
 *   group   – all IDs of the group (primary entry only)
 *   files   – moved files, relative to the uploads folder (primary entry only)
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Quarantine {

	const META = '_mvp_quarantine';
	const DIR  = 'mvp-quarantine';

	/** IDs of all media in quarantine (id => timestamp). */
	public static function items() {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META ) );
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$data = maybe_unserialize( $r->meta_value );
			$out[ (int) $r->post_id ] = is_array( $data ) && isset( $data['time'] ) ? (int) $data['time'] : 0;
		}
		return $out;
	}

	/**
	 * Total size of all files in quarantine in bytes (original and all sizes).
	 * The result is cached; the signature of count and ID sum of the entries
	 * makes invalidation on move, restore or delete unnecessary.
	 *
	 * @return int
	 */
	public static function total_size() {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META ) );
		$rows = (array) $rows;
		$sig  = count( $rows ) . ':' . array_sum( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ) );

		$cache = get_transient( 'mvp_qsize' );
		if ( is_array( $cache ) && isset( $cache['sig'], $cache['bytes'] ) && $cache['sig'] === $sig ) {
			return (int) $cache['bytes'];
		}

		$upload = wp_get_upload_dir();
		$qbase  = untrailingslashit( $upload['basedir'] ) . '/' . self::DIR;
		$bytes  = 0;
		foreach ( $rows as $r ) {
			$data = maybe_unserialize( $r->meta_value );
			if ( ! is_array( $data ) || empty( $data['files'] ) || ! is_array( $data['files'] ) ) {
				continue; // Members of a duplicate group have no files of their own.
			}
			foreach ( $data['files'] as $rel ) {
				if ( ! is_string( $rel ) || ! self::safe_rel( $rel ) ) {
					continue;
				}
				$path = $qbase . '/' . (int) $r->post_id . '/' . $rel;
				if ( is_file( $path ) ) {
					$bytes += (int) filesize( $path );
				}
			}
		}

		set_transient( 'mvp_qsize', array( 'sig' => $sig, 'bytes' => $bytes ), DAY_IN_SECONDS );
		return $bytes;
	}

	public static function is_quarantined( $id ) {
		return (bool) get_post_meta( (int) $id, self::META, true );
	}

	/**
	 * Other media library entries that point to the same file.
	 *
	 * @return int[]
	 */
	public static function siblings( $id ) {
		global $wpdb;
		$file = get_post_meta( (int) $id, '_wp_attached_file', true );
		if ( ! is_string( $file ) || '' === $file ) {
			return array();
		}
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s AND post_id <> %d",
				$file,
				(int) $id
			)
		);
		return array_values( array_map( 'intval', (array) $rows ) );
	}

	/**
	 * ID in whose quarantine subfolder the files are located.
	 */
	public static function primary_of( $id ) {
		$info = self::group_info( (int) $id );
		return $info ? $info['primary'] : (int) $id;
	}

	/**
	 * Move to quarantine.
	 *
	 * @param int   $id       Medium.
	 * @param int[] $siblings Other entries with the same file. The caller has
	 *                        checked that they are candidates or already in quarantine.
	 * @return int[]|WP_Error Affected IDs (the group) or error.
	 */
	public static function move( $id, $siblings = array() ) {
		$id       = (int) $id;
		$siblings = array_values( array_unique( array_diff( array_map( 'intval', (array) $siblings ), array( $id ) ) ) );

		if ( self::is_quarantined( $id ) ) {
			return new WP_Error( 'mvp_already', __( 'Already in quarantine.', 'wp-media-usage-checker' ) );
		}

		// Is the file already in quarantine (duplicate of a moved entry)? Then join.
		foreach ( $siblings as $sib ) {
			$info = self::group_info( $sib );
			if ( $info ) {
				return self::join_group( $id, $siblings, $info );
			}
		}

		$upload = wp_get_upload_dir();
		$base   = untrailingslashit( $upload['basedir'] );
		$qbase  = $base . '/' . self::DIR;
		$moved  = array();

		foreach ( self::candidates( $id ) as $rel ) {
			$src = $base . '/' . $rel;
			if ( ! is_file( $src ) ) {
				continue;
			}
			$dst = $qbase . '/' . $id . '/' . $rel;
			if ( ! wp_mkdir_p( dirname( $dst ) ) || ! @rename( $src, $dst ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				self::move_back( $id, $moved );
				return new WP_Error( 'mvp_move', __( 'File could not be moved (check permissions).', 'wp-media-usage-checker' ) );
			}
			$moved[] = $rel;
		}

		if ( ! $moved ) {
			$expected = (string) get_post_meta( $id, '_wp_attached_file', true );
			/* translators: %s: expected file path relative to the uploads folder */
			return new WP_Error( 'mvp_nofiles', sprintf( __( 'No files found on the server (expected: %s).', 'wp-media-usage-checker' ), '' !== $expected ? $expected : '–' ) );
		}

		self::protect_dir( $qbase );

		$group = array_merge( array( $id ), $siblings );
		$now   = time();
		update_post_meta(
			$id,
			self::META,
			array(
				'time'    => $now,
				'primary' => $id,
				'group'   => $group,
				'files'   => $moved,
			)
		);
		foreach ( $siblings as $sib ) {
			update_post_meta(
				$sib,
				self::META,
				array(
					'time'    => $now,
					'primary' => $id,
				)
			);
		}
		return $group;
	}

	/**
	 * Restore from quarantine (the whole group).
	 *
	 * @return int[]|WP_Error Affected IDs or error.
	 */
	public static function restore( $id ) {
		$info = self::group_info( (int) $id );
		if ( ! $info ) {
			return new WP_Error( 'mvp_none', __( 'Not in quarantine.', 'wp-media-usage-checker' ) );
		}

		if ( self::move_back( $info['primary'], $info['files'] ) ) {
			return new WP_Error( 'mvp_restore', __( 'Not all files could be restored (target path occupied or permissions missing).', 'wp-media-usage-checker' ) );
		}

		foreach ( $info['group'] as $member ) {
			delete_post_meta( $member, self::META );
		}
		$upload = wp_get_upload_dir();
		self::remove_tree( untrailingslashit( $upload['basedir'] ) . '/' . self::DIR . '/' . $info['primary'] );
		return $info['group'];
	}

	/**
	 * Delete permanently (media library entries of the group and quarantine files).
	 * Only for media in quarantine.
	 *
	 * @return int[]|WP_Error Affected IDs or error.
	 */
	public static function purge( $id ) {
		$info = self::group_info( (int) $id );
		if ( ! $info ) {
			return new WP_Error( 'mvp_none', __( 'Not in quarantine.', 'wp-media-usage-checker' ) );
		}

		// First the members without files, the primary entry last:
		// If anything fails, the group is kept together with its files.
		$members = array_values( array_diff( $info['group'], array( $info['primary'] ) ) );
		$members[] = $info['primary'];

		foreach ( $members as $member ) {
			if ( 'attachment' !== get_post_type( $member ) ) {
				return new WP_Error( 'mvp_type', __( 'Not a media item.', 'wp-media-usage-checker' ) );
			}
			if ( ! wp_delete_attachment( $member, true ) ) {
				return new WP_Error( 'mvp_delete', __( 'Deletion failed.', 'wp-media-usage-checker' ) );
			}
		}

		$upload = wp_get_upload_dir();
		self::remove_tree( untrailingslashit( $upload['basedir'] ) . '/' . self::DIR . '/' . $info['primary'] );
		return $info['group'];
	}

	/**
	 * Files of the quarantine groups of the given media, for the ZIP download.
	 *
	 * @param int[] $ids Attachment IDs (only those in quarantine count).
	 * @return array rel. path => absolute path (existing files only).
	 */
	public static function download_files( array $ids ) {
		$upload = wp_get_upload_dir();
		$qbase  = untrailingslashit( $upload['basedir'] ) . '/' . self::DIR;
		$seen   = array();
		$out    = array();
		foreach ( $ids as $id ) {
			$info = self::group_info( (int) $id );
			if ( ! $info || isset( $seen[ $info['primary'] ] ) ) {
				continue;
			}
			$seen[ $info['primary'] ] = true;
			foreach ( $info['files'] as $rel ) {
				$rel = (string) $rel;
				if ( ! self::safe_rel( $rel ) ) {
					continue;
				}
				$abs = $qbase . '/' . $info['primary'] . '/' . $rel;
				if ( is_file( $abs ) ) {
					$out[ $rel ] = $abs;
				}
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */

	/**
	 * Group info of a member in quarantine (null if not in quarantine).
	 * Also understands the format from 1.1.0–1.2.1 (without primary/group).
	 */
	private static function group_info( $id ) {
		$meta = get_post_meta( $id, self::META, true );
		if ( ! is_array( $meta ) ) {
			return null;
		}
		$primary = ! empty( $meta['primary'] ) ? (int) $meta['primary'] : $id;
		$pmeta   = ( $primary === $id ) ? $meta : get_post_meta( $primary, self::META, true );
		if ( ! is_array( $pmeta ) ) {
			return null;
		}
		$group = ! empty( $pmeta['group'] ) ? array_map( 'intval', (array) $pmeta['group'] ) : array( $primary );
		if ( ! in_array( $id, $group, true ) ) {
			$group[] = $id;
		}
		return array(
			'primary' => $primary,
			'group'   => array_values( array_unique( $group ) ),
			'files'   => ! empty( $pmeta['files'] ) ? (array) $pmeta['files'] : array(),
		);
	}

	/**
	 * Assign an entry (and further duplicates) to an existing quarantine group.
	 */
	private static function join_group( $id, $siblings, $info ) {
		$new     = array_values( array_diff( array_merge( array( $id ), $siblings ), $info['group'] ) );
		$primary = $info['primary'];
		$pmeta   = get_post_meta( $primary, self::META, true );
		$pmeta   = is_array( $pmeta ) ? $pmeta : array();

		$group = array_values( array_unique( array_merge( $info['group'], $new ) ) );
		$time  = time();

		$pmeta['primary'] = $primary;
		$pmeta['group']   = $group;
		$pmeta['files']   = $info['files'];
		if ( empty( $pmeta['time'] ) ) {
			$pmeta['time'] = $time;
		}
		update_post_meta( $primary, self::META, $pmeta );

		foreach ( $new as $member ) {
			if ( $member === $primary ) {
				continue;
			}
			update_post_meta(
				$member,
				self::META,
				array(
					'time'    => $time,
					'primary' => $primary,
				)
			);
		}
		return $new ? $new : array( $id );
	}

	/**
	 * Is at least one file of the medium (original, image sizes, backups) in the uploads folder?
	 *
	 * @param int $id Attachment ID.
	 * @return bool
	 */
	public static function has_files( $id ) {
		$upload = wp_get_upload_dir();
		$base   = untrailingslashit( $upload['basedir'] );
		foreach ( self::candidates( (int) $id ) as $rel ) {
			if ( is_file( $base . '/' . $rel ) ) {
				return true;
			}
		}
		return false;
	}

	/** All files of a medium (relative to the uploads folder), safe paths only. */
	private static function candidates( $id ) {
		$file = get_post_meta( $id, '_wp_attached_file', true );
		if ( ! is_string( $file ) || '' === $file ) {
			return array();
		}
		$dir  = dirname( $file );
		$dir  = ( '.' === $dir ) ? '' : $dir . '/';
		$list = array( $file );

		$meta = wp_get_attachment_metadata( $id );
		if ( is_array( $meta ) ) {
			if ( ! empty( $meta['original_image'] ) ) {
				$list[] = $dir . $meta['original_image'];
			}
			if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
				foreach ( $meta['sizes'] as $size ) {
					if ( ! empty( $size['file'] ) ) {
						$list[] = $dir . $size['file'];
					}
				}
			}
		}
		$backup = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
		if ( is_array( $backup ) ) {
			foreach ( $backup as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$list[] = $dir . $size['file'];
				}
			}
		}

		// WebP/AVIF companion files of optimization plugins (only if present, see move()).
		$extra = array();
		foreach ( $list as $rel ) {
			$extra[] = $rel . '.webp';
			$extra[] = $rel . '.avif';
			$extra[] = preg_replace( '/\.[^.\/]+$/', '.webp', $rel );
			$extra[] = preg_replace( '/\.[^.\/]+$/', '.avif', $rel );
		}

		$safe = array();
		foreach ( array_unique( array_merge( $list, $extra ) ) as $rel ) {
			if ( is_string( $rel ) && self::safe_rel( $rel ) ) {
				$safe[] = $rel;
			}
		}
		return $safe;
	}

	private static function safe_rel( $rel ) {
		return '' !== $rel
			&& '/' !== $rel[0]
			&& false === strpos( $rel, "\0" )
			&& false === strpos( $rel, '\\' )
			&& ! preg_match( '~(^|/)\.\.(/|$)~', $rel )
			&& 0 !== strpos( $rel, self::DIR . '/' );
	}

	/**
	 * Files back to their original location. Returns those that were not restored.
	 */
	private static function move_back( $id, $files ) {
		$upload = wp_get_upload_dir();
		$base   = untrailingslashit( $upload['basedir'] );
		$qbase  = $base . '/' . self::DIR . '/' . (int) $id;
		$failed = array();

		foreach ( (array) $files as $rel ) {
			if ( ! is_string( $rel ) || ! self::safe_rel( $rel ) ) {
				continue;
			}
			$from = $qbase . '/' . $rel;
			$to   = $base . '/' . $rel;
			if ( ! is_file( $from ) ) {
				continue;
			}
			if ( file_exists( $to ) || ! wp_mkdir_p( dirname( $to ) ) || ! @rename( $from, $to ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
				$failed[] = $rel;
			}
		}
		return $failed;
	}

	private static function protect_dir( $qbase ) {
		if ( ! is_file( $qbase . '/index.php' ) ) {
			file_put_contents( $qbase . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		if ( ! is_file( $qbase . '/.htaccess' ) ) {
			file_put_contents( // phpcs:ignore WordPress.WP.AlternativeFunctions
				$qbase . '/.htaccess',
				"<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n"
			);
		}
	}

	/** Delete a directory recursively – only below the quarantine folder. */
	private static function remove_tree( $dir ) {
		$upload = wp_get_upload_dir();
		$qbase  = realpath( untrailingslashit( $upload['basedir'] ) . '/' . self::DIR );
		$real   = realpath( $dir );
		if ( false === $qbase || false === $real || 0 !== strpos( $real, $qbase . DIRECTORY_SEPARATOR ) ) {
			return;
		}
		$items = scandir( $real );
		if ( false === $items ) {
			return;
		}
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $real . DIRECTORY_SEPARATOR . $item;
			if ( is_dir( $path ) && ! is_link( $path ) ) {
				self::remove_tree( $path );
			} else {
				@unlink( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			}
		}
		@rmdir( $real ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
	}
}
