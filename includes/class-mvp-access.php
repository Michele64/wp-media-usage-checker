<?php
/**
 * Zugriffsdatum (seit 1.5.0).
 *
 * Determines when the files of a medium were last accessed (original and
 * all image sizes), manages the settings (threshold in months, date basis,
 * automation) and contains the shared candidate/quarantine logic used by both the
 * manual bulk action and the automatic run.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Access {

	const OPT         = 'mvp_settings';
	const BLOCKED_TTL = 900;
	const BLOCKED_KEY = 'mvp_blocked';

	/** Erlaubte Datumsbasen. */
	public static function bases() {
		return array( 'newest', 'atime', 'mtime', 'upload' );
	}

	/** Labels of the date bases. */
	public static function basis_labels() {
		return array(
			'newest' => __( 'Newest value of access and modification date', 'wp-media-usage-checker' ),
			'atime'  => __( 'Access date only (atime)', 'wp-media-usage-checker' ),
			'mtime'  => __( 'Modification date only (mtime)', 'wp-media-usage-checker' ),
			'upload' => __( 'Upload date (database)', 'wp-media-usage-checker' ),
		);
	}

	public static function defaults() {
		return array(
			'months'        => 12,
			'basis'         => 'newest',
			'auto'          => 0,
			'auto_interval' => 'weekly',
			'auto_limit'    => 200,
		);
	}

	/**
	 * Limit input to allowed values.
	 *
	 * @param array $in Raw values.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d     = self::defaults();
		$in    = is_array( $in ) ? $in : array();
		$basis = isset( $in['basis'] ) ? (string) $in['basis'] : $d['basis'];
		$iv    = isset( $in['auto_interval'] ) ? (string) $in['auto_interval'] : $d['auto_interval'];

		return array(
			'months'        => max( 1, min( 120, (int) ( isset( $in['months'] ) ? $in['months'] : $d['months'] ) ) ),
			'basis'         => in_array( $basis, self::bases(), true ) ? $basis : $d['basis'],
			'auto'          => empty( $in['auto'] ) ? 0 : 1,
			'auto_interval' => 'daily' === $iv ? 'daily' : 'weekly',
			'auto_limit'    => max( 1, min( 2000, (int) ( isset( $in['auto_limit'] ) ? $in['auto_limit'] : $d['auto_limit'] ) ) ),
		);
	}

	/** Gespeicherte Einstellungen inkl. Standardwerten. */
	public static function settings() {
		return self::sanitize( get_option( self::OPT, array() ) );
	}

	public static function save( $in ) {
		$s = self::sanitize( $in );
		update_option( self::OPT, $s, false );
		return $s;
	}

	/**
	 * Cutoff: everything with a last access before this point in time counts as old.
	 *
	 * @param int|null $months Monate (null = Einstellung).
	 * @return int
	 */
	public static function cutoff( $months = null ) {
		if ( null === $months ) {
			$s      = self::settings();
			$months = $s['months'];
		}
		return (int) strtotime( '-' . max( 1, (int) $months ) . ' months', time() );
	}

	/**
	 * Last access to a medium: newest value across the original and all image sizes.
	 *
	 * @param int    $id    Attachment ID.
	 * @param string $file  File path relative to the uploads folder.
	 * @param string $basis newest|atime|mtime|upload.
	 * @return int Unix timestamp, 0 if unknown (e.g. file missing).
	 */
	public static function last_access( $id, $file, $basis ) {
		$id = (int) $id;

		if ( 'upload' === $basis ) {
			return (int) get_post_time( 'U', true, $id );
		}

		$file = (string) $file;
		if ( '' === $file || ! self::safe_rel( $file ) ) {
			return 0;
		}

		$upload = wp_get_upload_dir();
		$base   = untrailingslashit( $upload['basedir'] );
		$dir    = dirname( $file );
		$dir    = ( '.' === $dir ) ? '' : $dir . '/';
		$list   = array( $file );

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

		$max = 0;
		foreach ( $list as $rel ) {
			if ( ! is_string( $rel ) || ! self::safe_rel( $rel ) ) {
				continue;
			}
			$path = $base . '/' . $rel;
			if ( ! is_file( $path ) ) {
				continue;
			}
			$a = (int) @fileatime( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$m = (int) @filemtime( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			if ( 'atime' === $basis ) {
				$t = $a;
			} elseif ( 'mtime' === $basis ) {
				$t = $m;
			} else {
				$t = max( $a, $m );
			}
			$max = max( $max, $t );
		}

		return $max;
	}

	private static function safe_rel( $rel ) {
		return '' !== $rel
			&& '/' !== $rel[0]
			&& false === strpos( $rel, "\0" )
			&& false === strpos( $rel, '\\' )
			&& ! preg_match( '~(^|/)\.\.(/|$)~', $rel );
	}

	/**
	 * Sample check: does the server update access times at all?
	 * Uses the index of the last scan (without a database query).
	 *
	 * @return bool|null true = probably unreliable, false = ok, null = not enough data.
	 */
	public static function atime_unreliable() {
		$index = get_option( MVP_Scanner::OPT_INDEX, array() );
		if ( ! is_array( $index ) || count( $index ) < 5 ) {
			return null;
		}

		$keys = array_keys( $index );
		shuffle( $keys );
		$keys = array_slice( $keys, 0, 40 );

		$upload = wp_get_upload_dir();
		$base   = untrailingslashit( $upload['basedir'] );
		$n      = 0;
		$flat   = 0;
		foreach ( $keys as $id ) {
			$file = (string) $index[ $id ];
			if ( '' === $file || ! self::safe_rel( $file ) ) {
				continue;
			}
			$path = $base . '/' . $file;
			if ( ! is_file( $path ) ) {
				continue;
			}
			++$n;
			if ( (int) @fileatime( $path ) <= (int) @filemtime( $path ) + 1 ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
				++$flat;
			}
		}

		if ( $n < 5 ) {
			return null;
		}
		return ( $flat / $n ) >= 0.9;
	}

	/**
	 * Candidate: "not attached" in the last scan, no usage found, not yet in quarantine.
	 */
	public static function is_candidate( $id, $index, $refs ) {
		return isset( $index[ $id ] )
			&& ! isset( $refs[ $id ] )
			&& 'attachment' === get_post_type( $id )
			&& 0 === (int) get_post_field( 'post_parent', $id )
			&& ! MVP_Quarantine::is_quarantined( $id );
	}

	/**
	 * Move candidates to quarantine (including the check of duplicate groups).
	 *
	 * @return int[]|WP_Error Affected IDs or error.
	 */
	public static function quarantine_candidate( $id, $index, $refs ) {
		$id = (int) $id;

		// Only media that counted as "not attached" and without usage in the last scan.
		if ( ! self::is_candidate( $id, $index, $refs ) ) {
			return new WP_Error( 'mvp_not_candidate', __( 'Not a candidate (in use, attached or not in the scan).', 'wp-media-usage-checker' ) );
		}

		// If other entries point to the same file, they must be unused as well
		// (or already in quarantine), otherwise a used image would be destroyed.
		$siblings = MVP_Quarantine::siblings( $id );
		foreach ( $siblings as $sib ) {
			if ( ! MVP_Quarantine::is_quarantined( $sib ) && ! self::is_candidate( $sib, $index, $refs ) ) {
				/* translators: %d: ID of the other media entry */
				return new WP_Error( 'mvp_shared', sprintf( __( 'The same file is also used by media item #%d (attached or in use).', 'wp-media-usage-checker' ), $sib ) );
			}
		}

		return MVP_Quarantine::move( $id, $siblings );
	}

	/**
	 * Why can a candidate not be moved to quarantine?
	 *
	 * - missing: no file of the medium is left on the server (database corpse).
	 * - shared:  the same file also belongs to an entry that is attached or used
	 *            (duplicate). Moving it would destroy an image there.
	 *
	 * @param int   $id       Attachment ID.
	 * @param array $index    Index des letzten Scans.
	 * @param array $refs     Fundstellen des letzten Scans.
	 * @param array $siblings Other entries with the same file (null = determine).
	 * @return array|null array( 'code' => 'missing'|'shared', 'other' => int ) or null if movable.
	 */
	public static function blocked_one( $id, $index, $refs, $siblings = null ) {
		$id = (int) $id;
		if ( ! self::is_candidate( $id, $index, $refs ) ) {
			return null;
		}
		if ( null === $siblings ) {
			$siblings = MVP_Quarantine::siblings( $id );
		}

		$joins = false; // A duplicate is already in quarantine: joining the group is possible.
		foreach ( $siblings as $sib ) {
			if ( MVP_Quarantine::is_quarantined( $sib ) ) {
				$joins = true;
			}
		}

		if ( ! $joins && ! MVP_Quarantine::has_files( $id ) ) {
			return array(
				'code'  => 'missing',
				'other' => 0,
			);
		}

		foreach ( $siblings as $sib ) {
			if ( ! MVP_Quarantine::is_quarantined( $sib ) && ! self::is_candidate( $sib, $index, $refs ) ) {
				return array(
					'code'  => 'shared',
					'other' => (int) $sib,
				);
			}
		}
		return null;
	}

	/**
	 * All non-movable candidates (id => array( code, other )).
	 * Cached briefly and discarded after every action.
	 *
	 * @param array $index Index des letzten Scans.
	 * @param array $refs  Fundstellen des letzten Scans.
	 * @return array
	 */
	public static function blocked_all( $index, $refs ) {
		global $wpdb;

		$index = is_array( $index ) ? $index : array();
		$refs  = is_array( $refs ) ? $refs : array();
		$state = get_option( MVP_Scanner::OPT_STATE, array() );
		$sig   = md5( ( isset( $state['finished'] ) ? (int) $state['finished'] : 0 ) . '|' . count( $index ) . '|' . count( MVP_Quarantine::items() ) );

		$cache = get_transient( self::BLOCKED_KEY );
		if ( is_array( $cache ) && isset( $cache['sig'], $cache['map'] ) && $cache['sig'] === $sig ) {
			return $cache['map'];
		}

		$ids = array();
		foreach ( array_keys( $index ) as $id ) {
			if ( ! isset( $refs[ $id ] ) ) {
				$ids[] = (int) $id;
			}
		}

		$cand = array();
		foreach ( array_chunk( $ids, 500 ) as $chunk ) {
			_prime_post_caches( $chunk, false, false );
			update_meta_cache( 'post', $chunk );
			foreach ( $chunk as $id ) {
				if ( self::is_candidate( $id, $index, $refs ) ) {
					$cand[] = $id;
				}
			}
		}

		// Fetch all entries per file path in a few queries.
		$by_file = array();
		foreach ( $cand as $id ) {
			$f = get_post_meta( $id, '_wp_attached_file', true );
			if ( is_string( $f ) && '' !== $f ) {
				$by_file[ $f ][] = $id;
			}
		}
		$members = array();
		foreach ( array_chunk( array_keys( $by_file ), 200 ) as $chunk ) {
			$ph   = implode( ',', array_fill( 0, count( $chunk ), '%s' ) );
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value IN ({$ph})", $chunk ) ); // phpcs:ignore WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery
			foreach ( (array) $rows as $r ) {
				$members[ (string) $r->meta_value ][] = (int) $r->post_id;
			}
		}

		$map = array();
		foreach ( $cand as $id ) {
			$f    = get_post_meta( $id, '_wp_attached_file', true );
			$sibs = ( is_string( $f ) && isset( $members[ $f ] ) ) ? array_values( array_diff( $members[ $f ], array( $id ) ) ) : array();
			$b    = self::blocked_one( $id, $index, $refs, $sibs );
			if ( $b ) {
				$map[ $id ] = $b;
			}
		}

		set_transient( self::BLOCKED_KEY, array( 'sig' => $sig, 'map' => $map ), self::BLOCKED_TTL );
		return $map;
	}

	/** Discard the cache of non-movable candidates. */
	public static function clear_blocked_cache() {
		delete_transient( self::BLOCKED_KEY );
	}

	/**
	 * Delete only the database entry of a non-movable candidate.
	 *
	 * For a duplicate the shared file (with image sizes) stays untouched: WordPress
	 * would otherwise remove it together with the entry and destroy the used entry.
	 *
	 * @param int   $id      Attachment ID.
	 * @param array $blocked Result of blocked_one().
	 * @return true|WP_Error
	 */
	public static function drop_entry( $id, $blocked ) {
		$id = (int) $id;
		if ( 'attachment' !== get_post_type( $id ) ) {
			return new WP_Error( 'mvp_type', __( 'Not a media item.', 'wp-media-usage-checker' ) );
		}

		$keep = ( isset( $blocked['code'] ) && 'shared' === $blocked['code'] );
		if ( $keep ) {
			add_filter( 'wp_delete_file', '__return_empty_string', PHP_INT_MAX );
		}
		$res = wp_delete_attachment( $id, true );
		if ( $keep ) {
			remove_filter( 'wp_delete_file', '__return_empty_string', PHP_INT_MAX );
		}

		if ( ! $res ) {
			return new WP_Error( 'mvp_delete', __( 'Deletion failed.', 'wp-media-usage-checker' ) );
		}
		return true;
	}
}
