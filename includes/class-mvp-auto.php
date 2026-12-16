<?php
/**
 * Automatischer Lauf per WP-Cron (seit 1.5.0).
 *
 * Scans the media library on the server in steps (resumable via single events) and
 * then moves media to quarantine that have no usage and whose
 * last access is older than the threshold. Nothing is ever deleted permanently.
 *
 * The run uses strict mode (more hits = fewer moves) and
 * overwrites the results of a manual scan in the process.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Auto {

	const HOOK         = 'mvp_auto_run';
	const HOOK_STEP    = 'mvp_auto_step';
	const OPT_PROGRESS = 'mvp_auto_progress';
	const OPT_LAST     = 'mvp_auto_last';
	const LOCK         = 'mvp_auto_lock';
	const BUDGET       = 40;

	/** Reschedule events according to the settings. */
	public static function reschedule() {
		wp_clear_scheduled_hook( self::HOOK );
		$s = MVP_Access::settings();
		if ( $s['auto'] ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $s['auto_interval'], self::HOOK );
		} else {
			self::unschedule();
		}
	}

	/** Remove all events and intermediate states. */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
		wp_clear_scheduled_hook( self::HOOK_STEP );
		delete_option( self::OPT_PROGRESS );
		delete_transient( self::LOCK );
	}

	/** Geplanter Start eines Laufs. */
	public static function run() {
		$s = MVP_Access::settings();
		if ( ! $s['auto'] ) {
			return;
		}

		$p = get_option( self::OPT_PROGRESS );
		// Is one already running? Restart only if it obviously hangs (> 6 hours).
		if ( is_array( $p ) && ! empty( $p['started'] ) && ( time() - (int) $p['started'] ) < 6 * HOUR_IN_SECONDS ) {
			return;
		}

		// Include the frontend crawl if the last manual scan used it.
		$old = get_option( MVP_Scanner::OPT_STATE, array() );

		update_option(
			self::OPT_PROGRESS,
			array(
				'phase'    => 'index',
				'cursor'   => 0,
				'max'      => 0,
				'started'  => time(),
				'frontend' => empty( $old['flags']['frontend'] ) ? 0 : 1,
			),
			false
		);
		self::step();
	}

	/** Continues the scan with a time limit; schedules the next step if needed. */
	public static function step() {
		$s = MVP_Access::settings();
		$p = get_option( self::OPT_PROGRESS );
		if ( ! $s['auto'] || ! is_array( $p ) || get_transient( self::LOCK ) ) {
			return;
		}

		set_transient( self::LOCK, 1, 120 );
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );

		$flags = array(
			'revisions' => 0,
			'strict'    => 1,
			'frontend'  => ! empty( $p['frontend'] ),
		);
		$start = microtime( true );

		try {
			do {
				$scanner = new MVP_Scanner();
				$r       = $scanner->run_step( (string) $p['phase'], (int) $p['cursor'], (int) $p['max'], $flags );

				if ( ! empty( $r['finished'] ) ) {
					self::finish( $s );
					delete_transient( self::LOCK );
					return;
				}

				$p['phase']  = $r['phase'];
				$p['cursor'] = $r['cursor'];
				$p['max']    = $r['max'];
				update_option( self::OPT_PROGRESS, $p, false );
			} while ( ( microtime( true ) - $start ) < self::BUDGET );
		} catch ( Throwable $e ) {
			delete_option( self::OPT_PROGRESS );
			delete_transient( self::LOCK );
			update_option(
				self::OPT_LAST,
				array(
					'time'  => time(),
					'error' => $e->getMessage(),
				),
				false
			);
			return;
		}

		delete_transient( self::LOCK );
		wp_schedule_single_event( time() + 60, self::HOOK_STEP );
	}

	/** After the scan: move old candidates to quarantine. */
	private static function finish( $s ) {
		$index  = get_option( MVP_Scanner::OPT_INDEX, array() );
		$refs   = get_option( MVP_Scanner::OPT_REFS, array() );
		$index  = is_array( $index ) ? $index : array();
		$refs   = is_array( $refs ) ? $refs : array();
		$cut    = MVP_Access::cutoff( $s['months'] );
		$t0     = microtime( true );
		$tried   = 0;
		$moved   = 0;
		$failed  = 0;
		$skipped = 0;
		$blocked = MVP_Access::blocked_all( $index, $refs );

		foreach ( $index as $id => $file ) {
			$id = (int) $id;
			if ( $tried >= $s['auto_limit'] || ( microtime( true ) - $t0 ) > 60 ) {
				break;
			}
			if ( ! MVP_Access::is_candidate( $id, $index, $refs ) ) {
				continue;
			}
			// Duplicates of used media and entries without a file cannot be moved: skip.
			if ( isset( $blocked[ $id ] ) ) {
				++$skipped;
				continue;
			}
			$last = MVP_Access::last_access( $id, (string) $file, $s['basis'] );
			// Unknown (0) is deliberately left alone.
			if ( $last <= 0 || $last >= $cut ) {
				continue;
			}

			++$tried;
			$res = MVP_Access::quarantine_candidate( $id, $index, $refs );
			if ( is_wp_error( $res ) ) {
				++$failed;
			} else {
				$moved += count( (array) $res );
			}
		}

		update_option(
			self::OPT_LAST,
			array(
				'time'   => time(),
				'moved'   => $moved,
				'failed'  => $failed,
				'skipped' => $skipped,
			),
			false
		);
		delete_option( self::OPT_PROGRESS );
		MVP_Access::clear_blocked_cache();
	}
}
