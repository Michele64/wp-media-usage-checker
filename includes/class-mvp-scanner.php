<?php
/**
 * Scanner: finds references to unattached media.
 *
 * Works in small steps (time budget per request) so that
 * shared hosting gets through without timeouts. Read-only.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Scanner {

	const OPT_INDEX   = 'mvp_index';
	const OPT_REFS    = 'mvp_refs';
	const OPT_STATE   = 'mvp_state';
	const OPT_QUEUE   = 'mvp_queue';
	const TIME_BUDGET = 6.0;
	const MAX_SOURCES = 12;

	/** Order of the phases. */
	private $phases = array( 'index', 'posts', 'postmeta', 'options', 'termmeta', 'usermeta', 'frontend', 'finish' );

	/** id => relative file path (empty if unknown). */
	private $index = array();

	/** id => stem (normalized file name without extension/size). */
	private $stems = array();

	/** Stem => list of IDs. */
	private $stem_map = array();

	/** id => array( 's' => array( label => 1 ), 'more' => bool ). */
	private $refs = array();

	/** Regex alternation of the file extensions. */
	private $ext_pattern = '';

	private $revisions = false;
	private $strict    = false;
	private $frontend  = false;

	/* ------------------------------------------------------------------ */
	/* Public API                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * Runs one scan step.
	 *
	 * @param string $phase  Phase.
	 * @param int    $cursor Position in the phase.
	 * @param int    $max    Maximum ID (for progress only).
	 * @param array  $flags  Phase "index" only: revisions, strict.
	 * @return array
	 */
	public function run_step( $phase, $cursor, $max, $flags = array() ) {
		$phase  = in_array( $phase, $this->phases, true ) ? $phase : 'index';
		$cursor = max( 0, (int) $cursor );
		$max    = max( 0, (int) $max );

		if ( 'index' === $phase ) {
			return $this->phase_index( $flags );
		}

		$state           = get_option( self::OPT_STATE, array() );
		$this->revisions = ! empty( $state['flags']['revisions'] );
		$this->strict    = ! empty( $state['flags']['strict'] );
		$this->frontend  = ! empty( $state['flags']['frontend'] );

		$idx = get_option( self::OPT_INDEX, array() );
		$this->set_index( is_array( $idx ) ? $idx : array() );
		$refs       = get_option( self::OPT_REFS, array() );
		$this->refs = is_array( $refs ) ? $refs : array();

		if ( 'finish' === $phase ) {
			return $this->phase_finish( $state );
		}

		switch ( $phase ) {
			case 'posts':
				$res = $this->phase_posts( $cursor, $max );
				break;
			case 'postmeta':
				$res = $this->phase_postmeta( $cursor, $max );
				break;
			case 'options':
				$res = $this->phase_options( $cursor, $max );
				break;
			case 'termmeta':
				$res = $this->phase_termmeta( $cursor, $max );
				break;
			case 'frontend':
				$res = $this->phase_frontend( $cursor, $max );
				break;
			default:
				$res = $this->phase_usermeta( $cursor, $max );
				break;
		}

		update_option( self::OPT_REFS, $this->refs, false );

		return $this->response( $phase, $res['cursor'], $res['max'], $res['done'] );
	}

	/**
	 * Set the index (id => file) and build the stem tables.
	 * Public so that the logic can be tested without the WordPress DB.
	 *
	 * @param array $index id => relativer Dateipfad.
	 */
	public function set_index( array $index ) {
		$this->index = $index;

		$exts = $this->base_extensions();
		foreach ( $index as $file ) {
			$e = strtolower( pathinfo( (string) $file, PATHINFO_EXTENSION ) );
			if ( '' !== $e && preg_match( '/^[a-z0-9]{1,6}$/', $e ) ) {
				$exts[ $e ] = true;
			}
		}
		$this->ext_pattern = implode( '|', array_map( 'preg_quote', array_keys( $exts ) ) );

		$this->stems    = array();
		$this->stem_map = array();
		foreach ( $index as $id => $file ) {
			$file = (string) $file;
			if ( '' === $file ) {
				continue;
			}
			$stem = $this->normalize( pathinfo( $file, PATHINFO_FILENAME ) );
			if ( '' === $stem ) {
				continue;
			}
			$this->stems[ (int) $id ]  = $stem;
			$this->stem_map[ $stem ][] = (int) $id;
		}
	}

	/**
	 * Load the index from the database (for log analysis).
	 */
	public function load_index() {
		$idx = get_option( self::OPT_INDEX, array() );
		$this->set_index( is_array( $idx ) ? $idx : array() );
	}

	/**
	 * Maps a requested URL path (from an access log) to media from the index.
	 * Size variants (-300x200, -scaled, …) count towards the original. If the file has a
	 * subfolder (2020/01/), it must appear in the path.
	 *
	 * @param string $path Path, possibly still percent-encoded, without query string.
	 * @return int[]
	 */
	public function ids_for_path( $path ) {
		$path = (string) $path;
		$stem = $this->normalize( basename( $path ) );
		if ( '' === $stem || empty( $this->stem_map[ $stem ] ) ) {
			return array();
		}
		$decoded = strtolower( rawurldecode( $path ) );
		$out     = array();
		foreach ( $this->stem_map[ $stem ] as $id ) {
			$dir = dirname( strtolower( (string) $this->index[ $id ] ) );
			if ( '.' !== $dir && false === strpos( $decoded, '/' . $dir . '/' ) ) {
				continue;
			}
			$out[] = (int) $id;
		}
		return $out;
	}

	public function set_flags( $revisions, $strict ) {
		$this->revisions = (bool) $revisions;
		$this->strict    = (bool) $strict;
	}

	public function get_refs() {
		return $this->refs;
	}

	/* ------------------------------------------------------------------ */
	/* Phasen                                                              */
	/* ------------------------------------------------------------------ */

	private function phase_index( $flags ) {
		global $wpdb;

		$rows = $wpdb->get_results(
			"SELECT p.ID AS id, m.meta_value AS file, p.guid AS guid
			 FROM {$wpdb->posts} p
			 LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attached_file'
			 WHERE p.post_type = 'attachment' AND p.post_parent = 0 AND p.post_status <> 'trash'
			 ORDER BY p.ID ASC"
		);

		$items = array();
		foreach ( (array) $rows as $r ) {
			$file = (string) $r->file;
			if ( '' === $file && ! empty( $r->guid ) ) {
				$path = wp_parse_url( $r->guid, PHP_URL_PATH );
				$file = $path ? wp_basename( $path ) : '';
			}
			$items[ (int) $r->id ] = $file;
		}

		update_option( self::OPT_INDEX, $items, false );
		update_option( self::OPT_REFS, array(), false );
		delete_option( self::OPT_QUEUE );
		update_option(
			self::OPT_STATE,
			array(
				'version'  => MVP_VERSION,
				'started'  => time(),
				'finished' => 0,
				'flags'    => array(
					'revisions' => ! empty( $flags['revisions'] ),
					'strict'    => ! empty( $flags['strict'] ),
					'frontend'  => ! empty( $flags['frontend'] ),
				),
				'summary'  => array(),
			),
			false
		);

		return $this->response( 'index', 0, 0, true );
	}

	private function phase_posts( $cursor, $max ) {
		global $wpdb;
		$cond = $this->revisions ? "post_type <> 'attachment'" : "post_type NOT IN ('attachment','revision')";

		return $this->run_chunks(
			$cursor,
			$max,
			"SELECT MAX(ID) FROM {$wpdb->posts}",
			function ( $cur ) use ( $wpdb, $cond ) {
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT ID, post_content, post_excerpt, post_content_filtered FROM {$wpdb->posts}
						 WHERE ID > %d AND {$cond} AND post_status <> 'auto-draft' ORDER BY ID ASC LIMIT 40",
						$cur
					)
				);
			},
			function ( $row ) {
				$id = (int) $row->ID;
				$this->scan_text( $row->post_content, 'p:' . $id . ':c' );
				$this->scan_text( $row->post_excerpt, 'p:' . $id . ':e' );
				$this->scan_text( $row->post_content_filtered, 'p:' . $id . ':f' );
				return $id;
			}
		);
	}

	private function phase_postmeta( $cursor, $max ) {
		global $wpdb;
		$cond = $this->revisions ? "p.post_type <> 'attachment'" : "p.post_type NOT IN ('attachment','revision')";
		$skip = "'_wp_attached_file','_wp_attachment_metadata','_edit_lock','_edit_last','_wp_old_slug','_wp_trash_meta_status','_wp_trash_meta_time','_encloseme','_pingme'";

		return $this->run_chunks(
			$cursor,
			$max,
			"SELECT MAX(meta_id) FROM {$wpdb->postmeta}",
			function ( $cur ) use ( $wpdb, $cond, $skip ) {
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT m.meta_id AS rid, m.post_id AS oid, m.meta_key AS k, m.meta_value AS v
						 FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id
						 WHERE m.meta_id > %d AND {$cond} AND m.meta_key NOT IN ({$skip})
						 ORDER BY m.meta_id ASC LIMIT 100",
						$cur
					)
				);
			},
			function ( $row ) {
				$this->scan_value( $row->v, 'm:' . (int) $row->oid . ':' . $row->k, $row->k );
				return (int) $row->rid;
			}
		);
	}

	private function phase_options( $cursor, $max ) {
		global $wpdb;
		$t1 = $wpdb->esc_like( '_transient_' ) . '%';
		$t2 = $wpdb->esc_like( '_site_transient_' ) . '%';

		return $this->run_chunks(
			$cursor,
			$max,
			"SELECT MAX(option_id) FROM {$wpdb->options}",
			function ( $cur ) use ( $wpdb, $t1, $t2 ) {
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT option_id AS rid, option_name AS k, option_value AS v FROM {$wpdb->options}
						 WHERE option_id > %d AND option_name NOT LIKE %s AND option_name NOT LIKE %s
						 AND option_name NOT IN ('mvp_index','mvp_refs','mvp_state','cron','rewrite_rules')
						 ORDER BY option_id ASC LIMIT 100",
						$cur,
						$t1,
						$t2
					)
				);
			},
			function ( $row ) {
				$this->scan_value( $row->v, 'o:' . $row->k, $row->k );
				return (int) $row->rid;
			}
		);
	}

	private function phase_termmeta( $cursor, $max ) {
		global $wpdb;

		return $this->run_chunks(
			$cursor,
			$max,
			"SELECT MAX(meta_id) FROM {$wpdb->termmeta}",
			function ( $cur ) use ( $wpdb ) {
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT meta_id AS rid, term_id AS oid, meta_key AS k, meta_value AS v FROM {$wpdb->termmeta}
						 WHERE meta_id > %d ORDER BY meta_id ASC LIMIT 200",
						$cur
					)
				);
			},
			function ( $row ) {
				$this->scan_value( $row->v, 't:' . (int) $row->oid . ':' . $row->k, $row->k );
				return (int) $row->rid;
			}
		);
	}

	private function phase_usermeta( $cursor, $max ) {
		global $wpdb;
		$caps  = '%' . $wpdb->esc_like( 'capabilities' );
		$level = '%' . $wpdb->esc_like( 'user_level' );

		return $this->run_chunks(
			$cursor,
			$max,
			"SELECT MAX(umeta_id) FROM {$wpdb->usermeta}",
			function ( $cur ) use ( $wpdb, $caps, $level ) {
				return $wpdb->get_results(
					$wpdb->prepare(
						"SELECT umeta_id AS rid, user_id AS oid, meta_key AS k, meta_value AS v FROM {$wpdb->usermeta}
						 WHERE umeta_id > %d AND meta_key <> 'session_tokens'
						 AND meta_key NOT LIKE %s AND meta_key NOT LIKE %s
						 ORDER BY umeta_id ASC LIMIT 200",
						$cur,
						$caps,
						$level
					)
				);
			},
			function ( $row ) {
				$this->scan_value( $row->v, 'u:' . (int) $row->oid . ':' . $row->k, $row->k );
				return (int) $row->rid;
			}
		);
	}

	/**
	 * Optional phase: fetches the rendered frontend (all public post types, term and
	 * author archives, date archives) plus the stylesheets found there and searches the
	 * output for media. Finds what only exists at render time (theme/plugin output).
	 */
	private function phase_frontend( $cursor, $max ) {
		if ( ! $this->frontend ) {
			return array(
				'cursor' => 0,
				'max'    => 0,
				'done'   => true,
			);
		}

		$queue = get_option( self::OPT_QUEUE, array() );
		if ( 0 === $cursor || ! is_array( $queue ) || empty( $queue['q'] ) ) {
			$queue = $this->build_queue();
		}

		$start = microtime( true );
		$total = count( $queue['q'] );
		$done  = false;

		while ( microtime( true ) - $start < self::TIME_BUDGET ) {
			if ( $cursor >= count( $queue['q'] ) ) {
				$done = true;
				break;
			}
			$this->crawl_entry( (string) $queue['q'][ $cursor ], $queue );
			++$cursor;
		}
		$total = count( $queue['q'] );
		if ( ! $done && $cursor >= $total ) {
			$done = true;
		}

		update_option( self::OPT_QUEUE, $queue, false );

		return array(
			'cursor' => $cursor,
			'max'    => $total,
			'done'   => $done,
		);
	}

	/**
	 * List of everything to fetch: entries "p:ID" (post), "t:taxonomy:ID" (term),
	 * "a:post_type" (archive) and "u:URL". Permalinks are resolved lazily.
	 */
	private function build_queue() {
		global $wpdb;

		$q = array( 'u:' . home_url( '/' ) );

		$types = array_values( array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		if ( $types ) {
			$in  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_password = '' AND post_type IN ($in) ORDER BY ID ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$types
				)
			);
			foreach ( (array) $ids as $id ) {
				$q[] = 'p:' . (int) $id;
			}

			foreach ( $types as $pt ) {
				if ( get_post_type_archive_link( $pt ) ) {
					$q[] = 'a:' . $pt;
				}
			}

			// Month archives.
			$months = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT YEAR(post_date) AS y, MONTH(post_date) AS m FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in) ORDER BY y DESC, m DESC LIMIT 600", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$types
				)
			);
			foreach ( (array) $months as $r ) {
				$link = get_month_link( (int) $r->y, (int) $r->m );
				if ( $link ) {
					$q[] = 'u:' . $link;
				}
			}

			// Authors.
			$authors = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT post_author FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ($in)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$types
				)
			);
			foreach ( (array) $authors as $aid ) {
				$link = get_author_posts_url( (int) $aid );
				if ( $link ) {
					$q[] = 'u:' . $link;
				}
			}
		}

		// Term archives of all public taxonomies.
		foreach ( get_taxonomies( array( 'public' => true ) ) as $tax ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => true,
					'fields'     => 'ids',
				)
			);
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $tid ) {
				$q[] = 't:' . $tax . ':' . (int) $tid;
			}
		}

		$q = array_values( array_unique( $q ) );

		return array(
			'q'    => $q,
			'seen' => array(),
			'stat' => array(
				'pages'  => 0,
				'css'    => 0,
				'errors' => 0,
			),
		);
	}

	private function crawl_entry( $entry, array &$queue ) {
		$url = '';
		$css = false;

		if ( 0 === strpos( $entry, 'p:' ) ) {
			$url = (string) get_permalink( (int) substr( $entry, 2 ) );
		} elseif ( 0 === strpos( $entry, 't:' ) ) {
			$part = explode( ':', $entry, 3 );
			if ( 3 === count( $part ) ) {
				$link = get_term_link( (int) $part[2], $part[1] );
				$url  = is_wp_error( $link ) ? '' : (string) $link;
			}
		} elseif ( 0 === strpos( $entry, 'a:' ) ) {
			$url = (string) get_post_type_archive_link( substr( $entry, 2 ) );
		} elseif ( 0 === strpos( $entry, 'c:' ) ) {
			$url = substr( $entry, 2 );
			$css = true;
		} elseif ( 0 === strpos( $entry, 'u:' ) ) {
			$url = substr( $entry, 2 );
		}

		if ( '' === $url || ! $this->is_local_url( $url ) ) {
			return;
		}

		$args = apply_filters(
			'mvp_frontend_request_args',
			array(
				'timeout'             => 10,
				'redirection'         => 3,
				'sslverify'           => apply_filters( 'https_local_ssl_verify', false ),
				'user-agent'          => 'MediaUsageChecker/' . MVP_VERSION,
				'limit_response_size' => 5 * MB_IN_BYTES,
				'headers'             => array( 'Cache-Control' => 'no-cache' ),
			),
			$url
		);

		$resp = wp_remote_get( $url, $args );
		if ( is_wp_error( $resp ) || 200 !== (int) wp_remote_retrieve_response_code( $resp ) ) {
			++$queue['stat']['errors'];
			return;
		}
		$body = (string) wp_remote_retrieve_body( $resp );
		if ( '' === $body ) {
			return;
		}

		$path  = (string) wp_parse_url( $url, PHP_URL_PATH );
		$label = 'w:' . ( '' === $path ? '/' : $path );

		$this->scan_text( $body, $label, true );

		if ( $css ) {
			++$queue['stat']['css'];
			if ( false !== stripos( $body, '@import' ) && preg_match_all( '~@import\s+(?:url\(\s*)?["\']?([^"\')\s;]+)~i', $body, $m ) ) {
				foreach ( $m[1] as $ref ) {
					$this->queue_css( $this->absolute_url( $ref, $url ), $queue );
				}
			}
			return;
		}

		++$queue['stat']['pages'];
		if ( false !== stripos( $body, 'stylesheet' ) && preg_match_all( '~<link\b[^>]*>~i', $body, $tags ) ) {
			foreach ( $tags[0] as $tag ) {
				if ( preg_match( '~\brel\s*=\s*["\']?[^"\'>]*stylesheet~i', $tag ) && preg_match( '~\bhref\s*=\s*["\']([^"\']+)["\']~i', $tag, $h ) ) {
					$this->queue_css( $this->absolute_url( html_entity_decode( $h[1] ), $url ), $queue );
				}
			}
		}
	}

	private function queue_css( $url, array &$queue ) {
		if ( '' === $url || ! $this->is_local_url( $url ) ) {
			return;
		}
		$key = preg_replace( '~[?#].*$~', '', $url );
		if ( isset( $queue['seen'][ $key ] ) ) {
			return;
		}
		$queue['seen'][ $key ] = 1;
		$queue['q'][]          = 'c:' . $url;
	}

	private function absolute_url( $ref, $base ) {
		$ref = trim( (string) $ref );
		if ( '' === $ref || 0 === strpos( $ref, 'data:' ) ) {
			return '';
		}
		if ( 0 === strpos( $ref, '//' ) ) {
			return set_url_scheme( $ref, wp_parse_url( $base, PHP_URL_SCHEME ) );
		}
		if ( preg_match( '~^https?://~i', $ref ) ) {
			return $ref;
		}
		$p = wp_parse_url( $base );
		if ( empty( $p['scheme'] ) || empty( $p['host'] ) ) {
			return '';
		}
		$origin = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
		if ( '/' === $ref[0] ) {
			return $origin . $ref;
		}
		$dir = isset( $p['path'] ) ? preg_replace( '~/[^/]*$~', '/', $p['path'] ) : '/';
		return $origin . $dir . $ref;
	}

	/** Only fetch URLs of this site (no external hosts). */
	private function is_local_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$own  = wp_parse_url( home_url(), PHP_URL_HOST );
		$ok   = $host && $own && 0 === strcasecmp( $host, $own );
		return (bool) apply_filters( 'mvp_frontend_is_local_url', $ok, $url );
	}

	private function phase_finish( $state ) {
		$upload = wp_get_upload_dir();
		$base   = $upload['basedir'];
		$total  = count( $this->index );
		$used   = 0;
		$unused = 0;
		$bytes  = 0;

		foreach ( $this->index as $id => $file ) {
			if ( isset( $this->refs[ $id ] ) ) {
				++$used;
				continue;
			}
			++$unused;
			if ( '' !== $file ) {
				$path = $base . '/' . $file;
				if ( is_file( $path ) ) {
					$bytes += (int) filesize( $path );
				}
			}
		}

		$queue = get_option( self::OPT_QUEUE, array() );
		delete_option( self::OPT_QUEUE );

		$state['finished'] = time();
		$state['frontend'] = ( $this->frontend && is_array( $queue ) && isset( $queue['stat'] ) ) ? $queue['stat'] : array();
		$state['summary']  = array(
			'total'  => $total,
			'used'   => $used,
			'unused' => $unused,
			'bytes'  => $bytes,
		);
		update_option( self::OPT_STATE, $state, false );

		return $this->response( 'finish', 0, 0, true, true );
	}

	/* ------------------------------------------------------------------ */
	/* Helper functions for the phases                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Fetches rows in blocks until the time budget is used up.
	 */
	private function run_chunks( $cursor, $max, $max_sql, $fetch, $process ) {
		global $wpdb;

		if ( 0 === $cursor ) {
			$max = (int) $wpdb->get_var( $max_sql );
		}

		$start = microtime( true );
		$done  = false;

		while ( microtime( true ) - $start < self::TIME_BUDGET ) {
			$rows = call_user_func( $fetch, $cursor );
			if ( empty( $rows ) ) {
				$done = true;
				break;
			}
			foreach ( $rows as $row ) {
				$cursor = (int) call_user_func( $process, $row );
			}
		}

		return array(
			'cursor' => $cursor,
			'max'    => $max,
			'done'   => $done,
		);
	}

	private function response( $phase, $cursor, $max, $phase_done, $finished = false ) {
		$i    = (int) array_search( $phase, $this->phases, true );
		$frac = $phase_done ? 1 : ( $max > 0 ? min( 1, $cursor / $max ) : 0 );
		$pct  = (int) round( ( $i + $frac ) / count( $this->phases ) * 100 );
		$next = $phase;

		if ( $phase_done && ! $finished ) {
			$next   = $this->phases[ $i + 1 ];
			$cursor = 0;
			$max    = 0;
		}

		return array(
			'phase'    => $next,
			'cursor'   => $cursor,
			'max'      => $max,
			'pct'      => min( 100, $pct ),
			'label'    => $this->label( $next ),
			'finished' => $finished,
		);
	}

	private function label( $phase ) {
		switch ( $phase ) {
			case 'index':
				return __( 'Reading unattached media …', 'wp-media-usage-checker' );
			case 'posts':
				return __( 'Scanning posts, pages and layouts …', 'wp-media-usage-checker' );
			case 'postmeta':
				return __( 'Scanning post metadata (e.g. Enfold Layout Builder) …', 'wp-media-usage-checker' );
			case 'options':
				return __( 'Scanning options and theme settings …', 'wp-media-usage-checker' );
			case 'termmeta':
				return __( 'Scanning category and term metadata …', 'wp-media-usage-checker' );
			case 'usermeta':
				return __( 'Scanning user metadata …', 'wp-media-usage-checker' );
			case 'frontend':
				return __( 'Scanning the frontend (rendered pages and stylesheets) …', 'wp-media-usage-checker' );
			default:
				return __( 'Finishing …', 'wp-media-usage-checker' );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Erkennung                                                           */
	/* ------------------------------------------------------------------ */

	private function base_extensions() {
		$list = array(
			'jpg', 'jpeg', 'jpe', 'jfif', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp', 'ico', 'tif', 'tiff', 'heic', 'heif',
			'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'rtf', 'csv', 'txt',
			'zip', 'rar', '7z', 'gz', 'tar', 'epub',
			'mp3', 'm4a', 'ogg', 'oga', 'wav', 'flac', 'aac', 'wma',
			'mp4', 'm4v', 'mov', 'webm', 'avi', 'mkv', 'wmv', 'ogv', 'mpg', 'mpeg', '3gp', 'flv',
			'vtt', 'srt', 'woff', 'woff2', 'ttf', 'otf', 'eot',
		);
		return array_fill_keys( $list, true );
	}

	/**
	 * Normalizes a file name to a comparison stem:
	 * without extension, without -300x200, -scaled, -rotated, -e1234567890, @2x.
	 */
	public function normalize( $name ) {
		$name = strtolower( rawurldecode( (string) $name ) );
		$name = basename( str_replace( '\\', '/', $name ) );

		$guard = 0;
		do {
			$before = $name;

			if ( '' !== $this->ext_pattern && preg_match( '/^(.+)\.(?:' . $this->ext_pattern . ')$/', $name, $m ) ) {
				$name = $m[1];
			}
			if ( preg_match( '/^(.+?)(?:-\d+x\d+|-scaled|-rotated|-e\d{9,}|@\d+x)$/', $name, $m ) ) {
				$name = $m[1];
			}
		} while ( $name !== $before && ++$guard < 8 );

		return $name;
	}

	/**
	 * Searches free text (content, shortcodes, JSON, CSS) for references.
	 */
	public function scan_text( $s, $label, $files_only = false ) {
		if ( ! is_string( $s ) || strlen( $s ) < 3 ) {
			return;
		}

		/* 1) Attachment IDs in typical notations. */
		if ( false !== strpos( $s, 'wp-image-' ) && preg_match_all( '~wp-image-(\d+)~', $s, $m ) ) {
			foreach ( $m[1] as $n ) {
				$this->hit_id( (int) $n, $label );
			}
		}
		if ( ! $files_only && false !== strpos( $s, '"' ) ) {
			// Gutenberg/JSON: "id":123, "mediaId":"123"
			if ( preg_match_all( '~"[A-Za-z_]*[iI][dD]"\s*:\s*"?(\d+)~', $s, $m ) ) {
				foreach ( $m[1] as $n ) {
					$this->hit_id( (int) $n, $label );
				}
			}
			// "ids":[1,2,3]
			if ( preg_match_all( '~"[A-Za-z_]*[iI][dD]s"\s*:\s*\[([\d,\s"]+)\]~', $s, $m ) ) {
				foreach ( $m[1] as $list ) {
					$this->hit_list( $list, $label );
				}
			}
		}
		if ( ! $files_only && false !== strpos( $s, '=' ) && preg_match_all( '~\b([\w\-]++)\s*=\s*(["\'])([\d,\s]+)\2~', $s, $m, PREG_SET_ORDER ) ) {
			// Shortcode-Attribute (Enfold: attachment='123', WP: ids="1,2,3" …)
			foreach ( $m as $hit ) {
				if ( $this->key_hint( $hit[1] ) || preg_match( '/^(id|ids)$/i', $hit[1] ) ) {
					$this->hit_list( $hit[3], $label );
				}
			}
		}

		/* 2) Dateinamen (URLs, CSS, srcset, Shortcode-URLs). */
		if ( false === strpos( $s, '.' ) || '' === $this->ext_pattern || empty( $this->stem_map ) ) {
			return;
		}
		if ( ! preg_match_all( '~\.(?:' . $this->ext_pattern . ')(?![A-Za-z0-9])~i', $s, $m, PREG_OFFSET_CAPTURE ) ) {
			return;
		}

		$seps = " \t\r\n\"'<>()\\/|,;=[]{}:?&#";
		$seen = array();
		foreach ( $m[0] as $hit ) {
			$pos = (int) $hit[1];
			$i   = $pos - 1;
			while ( $i >= 0 && ( $pos - $i ) <= 200 && false === strpos( $seps, $s[ $i ] ) ) {
				--$i;
			}
			$token = substr( $s, $i + 1, $pos - $i - 1 );
			if ( '' === $token || isset( $seen[ $token ] ) ) {
				continue;
			}
			$seen[ $token ] = true;

			$stem = $this->normalize( $token );
			if ( '' !== $stem && isset( $this->stem_map[ $stem ] ) ) {
				foreach ( $this->stem_map[ $stem ] as $id ) {
					$this->add_ref( $id, $label );
				}
			}
		}
	}

	/**
	 * Value from meta/options: number, list of numbers, serialized, JSON or text.
	 */
	public function scan_value( $value, $label, $key = '' ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return;
		}

		if ( strlen( $value ) <= 400 && preg_match( '/^\s*\d+(?:\s*,\s*\d+)*\s*$/', $value ) ) {
			if ( $this->strict || $this->key_hint( $key ) ) {
				$this->hit_list( $value, $label );
			}
			return;
		}

		$this->scan_text( $value, $label );

		$first = $value[0];
		if ( 'a' === $first || 'O' === $first ) {
			if ( is_serialized( $value ) ) {
				$data = @unserialize( $value, array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions
				if ( is_array( $data ) ) {
					$this->walk( $data, $label, $key, 0 );
				}
			}
		} elseif ( '{' === $first || '[' === $first ) {
			$data = json_decode( $value, true );
			if ( is_array( $data ) ) {
				$this->walk( $data, $label, $key, 0 );
			}
		}
	}

	private function walk( $arr, $label, $hint, $depth ) {
		if ( $depth > 8 ) {
			return;
		}
		foreach ( $arr as $k => $v ) {
			$h = ( is_string( $k ) && ! is_numeric( $k ) ) ? $k : $hint;
			if ( is_array( $v ) ) {
				$this->walk( $v, $label, $h, $depth + 1 );
			} elseif ( is_int( $v ) ) {
				if ( $this->strict || $this->key_hint( $h ) ) {
					$this->hit_id( $v, $label );
				}
			} elseif ( is_string( $v ) && '' !== $v ) {
				$this->scan_value( $v, $label, $h );
			}
		}
	}

	private function key_hint( $key ) {
		return (bool) preg_match(
			'/(image|img|logo|icon|thumb|photo|foto|bild|pic|background|bg|banner|header|cover|galler|galerie|slide|attachment|media|file|avatar|poster|hero|video|audio|download|pdf|upload|graphic|badge|brand|texture|pattern|overlay|splash|og_|social)/i',
			(string) $key
		);
	}

	private function hit_list( $list, $label ) {
		if ( preg_match_all( '/\d+/', (string) $list, $m ) ) {
			foreach ( $m[0] as $n ) {
				$this->hit_id( (int) $n, $label );
			}
		}
	}

	private function hit_id( $id, $label ) {
		if ( $id > 0 && isset( $this->index[ $id ] ) ) {
			$this->add_ref( $id, $label );
		}
	}

	private function add_ref( $id, $label ) {
		if ( ! isset( $this->refs[ $id ] ) ) {
			$this->refs[ $id ] = array(
				's'    => array(),
				'more' => false,
			);
		}
		$r =& $this->refs[ $id ];
		if ( isset( $r['s'][ $label ] ) ) {
			return;
		}
		if ( count( $r['s'] ) < self::MAX_SOURCES ) {
			$r['s'][ $label ] = 1;
		} else {
			$r['more'] = true;
		}
	}
}
