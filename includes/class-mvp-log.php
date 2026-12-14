<?php
/**
 * Access-Log-Auswertung (seit 1.3.0).
 *
 * The browser reads the log files, reduces them to requests in uploads/ and sends
 * only aggregated rows (path, referrer host, bot yes/no, count, first/last
 * point in time). Counters per medium are built from them here. Neither IP addresses nor
 * user agents nor full referrer URLs are stored.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Log {

	const OPT       = 'mvp_logstats';
	const MAX_REFS  = 8;
	const MAX_ROWS  = 3000;

	/** Leere Struktur. */
	private static function blank() {
		return array(
			'ids'  => array(),
			'meta' => array(
				'min'     => 0,
				'max'     => 0,
				'lines'   => 0,
				'files'   => array(),
				'updated' => 0,
			),
		);
	}

	public static function load() {
		$d = get_option( self::OPT, array() );
		if ( ! is_array( $d ) || ! isset( $d['ids'], $d['meta'] ) ) {
			return self::blank();
		}
		return $d;
	}

	public static function reset() {
		delete_option( self::OPT );
	}

	public static function has_data() {
		$d = self::load();
		return ! empty( $d['meta']['updated'] );
	}

	/**
	 * Was this file (name, size, modification date) already imported?
	 */
	public static function has_file( $sig ) {
		$d = self::load();
		return in_array( (string) $sig, $d['meta']['files'], true );
	}

	/**
	 * End of a file: record rows, time range and signature.
	 */
	public static function add_meta( $lines, $min, $max, $sig ) {
		$d = self::load();
		$m = &$d['meta'];

		$m['lines'] += max( 0, (int) $lines );
		$min         = max( 0, (int) $min );
		$max         = max( 0, (int) $max );
		if ( $min > 0 && ( 0 === $m['min'] || $min < $m['min'] ) ) {
			$m['min'] = $min;
		}
		if ( $max > $m['max'] ) {
			$m['max'] = $max;
		}
		if ( '' !== (string) $sig && ! in_array( (string) $sig, $m['files'], true ) ) {
			$m['files'][] = (string) $sig;
		}
		$m['updated'] = time();

		update_option( self::OPT, $d, false );
	}

	/**
	 * Aggregierte Zeilen verbuchen.
	 *
	 * @param array $rows Je Zeile: array( path, refHost, bot(0|1), n, first, last ).
	 * @return int Anzahl zugeordneter Zeilen.
	 */
	public static function add_rows( array $rows ) {
		$scanner = new MVP_Scanner();
		$scanner->load_index();

		$d    = self::load();
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		$own  = strtolower( preg_replace( '/^www\./', '', (string) $home ) );

		$matched = 0;
		foreach ( array_slice( $rows, 0, self::MAX_ROWS ) as $row ) {
			if ( ! is_array( $row ) || count( $row ) < 6 ) {
				continue;
			}
			$path = substr( (string) $row[0], 0, 600 );
			$ref  = strtolower( substr( (string) $row[1], 0, 100 ) );
			$bot  = ! empty( $row[2] );
			$n    = max( 1, (int) $row[3] );
			$t1   = max( 0, (int) $row[4] );
			$t2   = max( 0, (int) $row[5] );

			$ids = $scanner->ids_for_path( $path );
			if ( ! $ids ) {
				continue;
			}
			++$matched;

			$ref_key = preg_replace( '/^www\./', '', $ref );
			foreach ( $ids as $id ) {
				if ( ! isset( $d['ids'][ $id ] ) ) {
					$d['ids'][ $id ] = array(
						'h'     => 0,
						'b'     => 0,
						'first' => 0,
						'last'  => 0,
						'own'   => 0,
						'ref'   => array(),
					);
				}
				$e = &$d['ids'][ $id ];

				if ( $bot ) {
					$e['b'] += $n;
					unset( $e );
					continue;
				}

				$e['h'] += $n;
				if ( $t1 > 0 && ( 0 === $e['first'] || $t1 < $e['first'] ) ) {
					$e['first'] = $t1;
				}
				if ( $t2 > $e['last'] ) {
					$e['last'] = $t2;
				}

				if ( '' !== $ref_key && $ref_key === $own ) {
					$e['own'] += $n;
				} else {
					$label            = '' === $ref_key ? '-' : $ref_key;
					$e['ref'][ $label ] = ( isset( $e['ref'][ $label ] ) ? $e['ref'][ $label ] : 0 ) + $n;
					if ( count( $e['ref'] ) > self::MAX_REFS ) {
						arsort( $e['ref'] );
						$e['ref'] = array_slice( $e['ref'], 0, self::MAX_REFS, true );
					}
				}
				unset( $e );
			}
		}

		update_option( self::OPT, $d, false );
		return $matched;
	}

	/**
	 * Counters of a medium (or null).
	 */
	public static function entry( $data, $id ) {
		return isset( $data['ids'][ $id ] ) ? $data['ids'][ $id ] : null;
	}
}
