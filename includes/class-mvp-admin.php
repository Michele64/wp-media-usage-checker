<?php
/**
 * Admin interface: start scan, filter results, CSV export.
 *
 * @package WP_Media_Usage_Checker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MVP_Admin {

	const PER_PAGE = 25;

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_mvp_scan', array( $this, 'ajax_scan' ) );
		add_action( 'wp_ajax_mvp_results', array( $this, 'ajax_results' ) );
		add_action( 'wp_ajax_mvp_reset', array( $this, 'ajax_reset' ) );
		add_action( 'wp_ajax_mvp_action', array( $this, 'ajax_action' ) );
		add_action( 'wp_ajax_mvp_log', array( $this, 'ajax_log' ) );
		add_action( 'wp_ajax_mvp_updraft', array( $this, 'ajax_updraft' ) );
		add_action( 'wp_ajax_mvp_updraft_backup', array( $this, 'ajax_updraft_backup' ) );
		add_action( 'wp_ajax_mvp_settings', array( $this, 'ajax_settings' ) );
		add_action( 'admin_post_mvp_export', array( $this, 'export_csv' ) );
		add_action( 'admin_post_mvp_download', array( $this, 'download_zip' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MVP_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Adds a "Settings" link to the plugin list.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'upload.php?page=mvp' ) ) . '">' . esc_html__( 'Settings', 'wp-media-usage-checker' ) . '</a>'
		);
		return $links;
	}

	/* ------------------------------------------------------------------ */
	/* Menu and assets                                                     */
	/* ------------------------------------------------------------------ */

	public function menu() {
		add_submenu_page(
			'upload.php',
			__( 'Media Usage Checker', 'wp-media-usage-checker' ),
			__( 'Usage Checker', 'wp-media-usage-checker' ),
			'manage_options',
			'mvp',
			array( $this, 'render_page' )
		);
	}

	public function assets( $hook ) {
		if ( 'media_page_mvp' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'mvp-admin', MVP_URL . 'assets/admin.css', array(), MVP_VERSION );
		wp_enqueue_script( 'mvp-admin', MVP_URL . 'assets/admin.js', array(), MVP_VERSION, true );
		wp_enqueue_script( 'mvp-log-import', MVP_URL . 'assets/log-import.js', array( 'mvp-admin' ), MVP_VERSION, true );

		$state = get_option( MVP_Scanner::OPT_STATE, array() );

		wp_localize_script(
			'mvp-admin',
			'mvpData',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'exportUrl'   => admin_url( 'admin-post.php' ),
				'nonce'       => wp_create_nonce( 'mvp_nonce' ),
				'exportNonce' => wp_create_nonce( 'mvp_export' ),
				'downloadNonce' => wp_create_nonce( 'mvp_download' ),
				'hasResults'  => ! empty( $state['finished'] ),
				'i18n'        => array(
					'running'      => __( 'Scan running …', 'wp-media-usage-checker' ),
					'start'        => __( 'Start scan', 'wp-media-usage-checker' ),
					'rescan'       => __( 'Scan again', 'wp-media-usage-checker' ),
					'done'         => __( 'Scan complete.', 'wp-media-usage-checker' ),
					'error'        => __( 'Scan failed. Please try again.', 'wp-media-usage-checker' ),
					'retrying'     => __( 'Connection problem, retrying …', 'wp-media-usage-checker' ),
					'confirmReset' => __( 'Really discard the saved scan results?', 'wp-media-usage-checker' ),
					'loading'      => __( 'Loading …', 'wp-media-usage-checker' ),
					'page'         => __( 'Page %1$s of %2$s', 'wp-media-usage-checker' ),
					'entries'      => __( '%s entries', 'wp-media-usage-checker' ),
					'nothing'      => __( 'Please select entries first.', 'wp-media-usage-checker' ),
					'confirmMove'  => __( 'Move the selected files to quarantine? They will no longer be accessible in the media library, but can be restored.', 'wp-media-usage-checker' ),
					'confirmBack'  => __( 'Restore the selected files from quarantine?', 'wp-media-usage-checker' ),
					'confirmPurge' => __( 'Permanently delete the selected media? This cannot be undone.', 'wp-media-usage-checker' ),
					'result'       => __( 'Done: %1$s, failed: %2$s', 'wp-media-usage-checker' ),
					'updraftOn'    => __( 'The quarantine folder is now excluded from UpdraftPlus backups.', 'wp-media-usage-checker' ),
					'backupStarted' => __( 'The uploads backup was started in the background. Progress and result are shown on the UpdraftPlus page.', 'wp-media-usage-checker' ),
					'backupRunning' => __( 'An uploads backup was already started a short while ago.', 'wp-media-usage-checker' ),
					'dlConfirm'    => __( 'First download the selected media as a ZIP file and then delete them permanently? After the download has started you will be asked once more before anything is deleted.', 'wp-media-usage-checker' ),
					'dlDelete'     => __( 'The download has started. Once the ZIP file has been saved completely, the selected media can be deleted permanently now. This cannot be undone. Delete now?', 'wp-media-usage-checker' ),
					'dlFailed'     => __( 'The download did not start. Nothing was deleted.', 'wp-media-usage-checker' ),
					'dlWaiting'    => __( 'Creating the ZIP file …', 'wp-media-usage-checker' ),
					'dlTooMany'    => __( 'Too many media selected for one download (maximum 500).', 'wp-media-usage-checker' ),
					'purgeHint'    => self::updraft_active() ? __( 'UpdraftPlus is installed: before deleting, make sure a current backup of the uploads folder exists (button “Back up uploads folder now” in the backup section).', 'wp-media-usage-checker' ) : '',
					'updraftOff'   => __( 'The quarantine folder is part of the UpdraftPlus backups again.', 'wp-media-usage-checker' ),
					'selected'     => __( '%1$s of %2$s selected', 'wp-media-usage-checker' ),
					'confirmHits'  => __( 'Warning: according to the access log, at least one selected medium was still requested. Move to quarantine anyway?', 'wp-media-usage-checker' ),
					'logPick'      => __( 'Please select one or more log files first.', 'wp-media-usage-checker' ),
					'logReading'   => __( 'Reading %1$s: %2$s lines …', 'wp-media-usage-checker' ),
					'logSkip'      => __( '%s was already imported and skipped.', 'wp-media-usage-checker' ),
					'logDone'      => __( 'Done: %1$s lines read, %2$s accesses to uploads found.', 'wp-media-usage-checker' ),
					'logGz'        => __( 'This browser cannot decompress .gz files. Please extract the file first.', 'wp-media-usage-checker' ),
					'logFail'      => __( 'Error while analysing the log:', 'wp-media-usage-checker' ),
					'logConfirmReset' => __( 'Really discard the stored log counters?', 'wp-media-usage-checker' ),
					'settingsSaved' => __( 'Settings saved.', 'wp-media-usage-checker' ),
					'confirmDrop'  => __( 'Delete only the entry in the media library? For duplicates, the shared file is kept; for missing files there is nothing to lose. The entry itself is removed permanently.', 'wp-media-usage-checker' ),
					'confirmDropAll' => __( 'Delete ALL entries that cannot be moved (duplicates and entries without a file) from the media library? Shared files are kept. The entries themselves are removed permanently.', 'wp-media-usage-checker' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Page                                                                */
	/* ------------------------------------------------------------------ */

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$state    = get_option( MVP_Scanner::OPT_STATE, array() );
		$has      = ! empty( $state['finished'] );
		$theme    = wp_get_theme();
		$is_enfold = in_array( 'enfold', array( strtolower( (string) $theme->get_stylesheet() ), strtolower( (string) $theme->get_template() ) ), true );
		?>
		<div class="wrap mvp-wrap">
			<h1>
				<?php esc_html_e( 'Media Usage Checker', 'wp-media-usage-checker' ); ?>
				<span class="mvp-version">v<?php echo esc_html( MVP_VERSION ); ?></span>
			</h1>

			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'The scan is read-only. It lists all media files that are not attached to a post (“unattached”) and shows where they are still being used.', 'wp-media-usage-checker' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Files are only changed on an explicit click: first into quarantine (restorable), and only then deleted permanently.', 'wp-media-usage-checker' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Important: “No match found” is only a hint, not proof. Not detected are, for example, references from theme files, external sites, newsletters or files on the server. Always create a backup before deleting.', 'wp-media-usage-checker' ); ?>
				</p>
			</div>

			<?php if ( $is_enfold ) : ?>
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'Enfold detected: layout builder data (shortcodes and meta) as well as the Enfold theme options are scanned too.', 'wp-media-usage-checker' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="mvp-box">
				<h2><?php esc_html_e( 'Scan', 'wp-media-usage-checker' ); ?></h2>
				<p>
					<label>
						<input type="checkbox" id="mvp-rev" />
						<?php esc_html_e( 'Include revisions (more thorough, but slower)', 'wp-media-usage-checker' ); ?>
					</label>
					<br />
					<label>
						<input type="checkbox" id="mvp-strict" />
						<?php esc_html_e( 'Strict mode: treat every number in metadata and options as a possible media ID (more matches, more false alarms)', 'wp-media-usage-checker' ); ?>
					</label>
					<br />
					<label>
						<input type="checkbox" id="mvp-frontend" />
						<?php esc_html_e( 'Also scan the frontend: fetch all public pages, archives and their stylesheets (finds media used only by theme/plugin output; slower, only publicly visible content)', 'wp-media-usage-checker' ); ?>
					</label>
				</p>
				<p>
					<button type="button" class="button button-primary" id="mvp-start">
						<?php echo $has ? esc_html__( 'Scan again', 'wp-media-usage-checker' ) : esc_html__( 'Start scan', 'wp-media-usage-checker' ); ?>
					</button>
					<button type="button" class="button" id="mvp-reset"<?php echo $has ? '' : ' style="display:none"'; ?>>
						<?php esc_html_e( 'Discard results', 'wp-media-usage-checker' ); ?>
					</button>
				</p>
				<div class="mvp-progress" id="mvp-progress" hidden>
					<div class="mvp-progress__bar"><span id="mvp-bar"></span></div>
					<p class="mvp-progress__label" id="mvp-label"></p>
				</div>
			</div>

			<?php $this->render_access_box(); ?>

			<div id="mvp-results" class="mvp-box"<?php echo $has ? '' : ' hidden'; ?>>
				<h2><?php esc_html_e( 'Result', 'wp-media-usage-checker' ); ?></h2>
				<div id="mvp-summary"></div>

				<?php if ( self::updraft_active() ) : ?>
				<div class="mvp-logbox">
				<h3><?php esc_html_e( 'Backups (UpdraftPlus)', 'wp-media-usage-checker' ); ?></h3>
				<p>
				<label>
				<input type="checkbox" id="mvp-updraft"<?php echo self::updraft_excluded() ? ' checked' : ''; ?> />
				<?php esc_html_e( 'Exclude quarantine folder from UpdraftPlus backups', 'wp-media-usage-checker' ); ?>
				</label>
				<span id="mvp-updraft-msg" class="description"></span>
				</p>
				<p>
				<button type="button" class="button" id="mvp-updraft-backup"><?php esc_html_e( 'Back up uploads folder now (UpdraftPlus)', 'wp-media-usage-checker' ); ?></button>
				<a class="button-link" href="<?php echo esc_url( admin_url( 'options-general.php?page=updraftplus' ) ); ?>"><?php esc_html_e( 'Open UpdraftPlus', 'wp-media-usage-checker' ); ?></a>
				<span id="mvp-updraft-backup-msg" class="description"></span>
				</p>
				<p class="description"><?php esc_html_e( 'Recommended before permanently deleting media. Starts a backup of the uploads folder only (no database, plugins or themes) with your UpdraftPlus storage settings.', 'wp-media-usage-checker' ); ?></p>
				<p class="description"><?php esc_html_e( 'Adds “mvp-quarantine” to the uploads exclusion list. Note: files in quarantine are then not included in new backups. If you still want them backed up, leave the box unchecked until after the final deletion.', 'wp-media-usage-checker' ); ?></p>
				</div>
				<?php endif; ?>

					<div class="mvp-logbox">
					<h3><?php esc_html_e( 'Access log (optional)', 'wp-media-usage-checker' ); ?></h3>
					<p class="description">
						<?php esc_html_e( 'Shows whether media are still being requested, e.g. by podcast apps or external sites. Download log files (.log, .txt, .gz) from your host and select them here. The analysis runs in the browser; only counters per medium are stored – no IP addresses and no user agents.', 'wp-media-usage-checker' ); ?>
					</p>
					<p class="description">
						<?php esc_html_e( 'The longer the period (several months), the more meaningful. No requests within a few days prove nothing.', 'wp-media-usage-checker' ); ?>
					</p>
					<p>
						<input type="file" id="mvp-log-files" accept=".log,.txt,.gz,text/plain" multiple />
						<button type="button" class="button" id="mvp-log-start"><?php esc_html_e( 'Analyse log', 'wp-media-usage-checker' ); ?></button>
						<button type="button" class="button" id="mvp-log-reset"<?php echo MVP_Log::has_data() ? '' : ' style="display:none"'; ?>><?php esc_html_e( 'Discard log data', 'wp-media-usage-checker' ); ?></button>
						<span id="mvp-log-status" class="description"></span>
					</p>
				</div>

				<div class="mvp-filters">
					<label>
						<?php esc_html_e( 'Show:', 'wp-media-usage-checker' ); ?>
						<select id="mvp-f-filter">
							<option value="unused"><?php esc_html_e( 'No match found (candidates)', 'wp-media-usage-checker' ); ?></option>
							<option value="used"><?php esc_html_e( 'In use', 'wp-media-usage-checker' ); ?></option>
							<option value="all"><?php esc_html_e( 'All unattached', 'wp-media-usage-checker' ); ?></option>
							<option value="quarantine"><?php esc_html_e( 'In quarantine', 'wp-media-usage-checker' ); ?></option>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Type:', 'wp-media-usage-checker' ); ?>
						<select id="mvp-f-type">
							<option value=""><?php esc_html_e( 'All', 'wp-media-usage-checker' ); ?></option>
							<option value="image"><?php esc_html_e( 'Images', 'wp-media-usage-checker' ); ?></option>
							<option value="application"><?php esc_html_e( 'Documents', 'wp-media-usage-checker' ); ?></option>
							<option value="audio"><?php esc_html_e( 'Audio', 'wp-media-usage-checker' ); ?></option>
							<option value="video"><?php esc_html_e( 'Video', 'wp-media-usage-checker' ); ?></option>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Requests:', 'wp-media-usage-checker' ); ?>
						<select id="mvp-f-hits">
							<option value=""><?php esc_html_e( 'All', 'wp-media-usage-checker' ); ?></option>
							<option value="with"><?php esc_html_e( 'With requests', 'wp-media-usage-checker' ); ?></option>
							<option value="without"><?php esc_html_e( 'Without requests', 'wp-media-usage-checker' ); ?></option>
						</select>
					</label>
					<label>
						<?php esc_html_e( 'Search:', 'wp-media-usage-checker' ); ?>
						<input type="search" id="mvp-f-search" placeholder="<?php echo esc_attr__( 'Title or file name', 'wp-media-usage-checker' ); ?>" />
					</label>
					<label>
							<?php esc_html_e( 'Access:', 'wp-media-usage-checker' ); ?>
							<select id="mvp-f-access">
								<option value=""><?php esc_html_e( 'All', 'wp-media-usage-checker' ); ?></option>
								<option value="old"><?php esc_html_e( 'Last access older than the threshold', 'wp-media-usage-checker' ); ?></option>
								<option value="recent"><?php esc_html_e( 'Last access within the threshold', 'wp-media-usage-checker' ); ?></option>
							</select>
						</label>
						<a href="#" class="button" id="mvp-export"><?php esc_html_e( 'Export CSV', 'wp-media-usage-checker' ); ?></a>
				</div>

				<div class="mvp-bulk">
					<button type="button" class="button" id="mvp-b-move" data-op="quarantine"><?php esc_html_e( 'Move selection to quarantine', 'wp-media-usage-checker' ); ?></button>
					<button type="button" class="button" id="mvp-b-restore" data-op="restore"><?php esc_html_e( 'Restore selection', 'wp-media-usage-checker' ); ?></button>
					<button type="button" class="button button-link-delete" id="mvp-b-purge" data-op="purge"><?php esc_html_e( 'Delete selection permanently', 'wp-media-usage-checker' ); ?></button>
					<button type="button" class="button button-link-delete" id="mvp-b-dlpurge"><?php esc_html_e( 'Download, then delete permanently', 'wp-media-usage-checker' ); ?></button>
					<button type="button" class="button button-link-delete" id="mvp-b-drop" style="display:none"><?php esc_html_e( 'Delete entries that cannot be moved', 'wp-media-usage-checker' ); ?> (<span id="mvp-drop-n">0</span>)</button>
					<span id="mvp-sel-info" class="description"></span> <span id="mvp-bulk-msg" class="description"></span>
				</div>

				<table class="widefat striped mvp-table" id="mvp-table" data-filter="unused">
					<thead>
						<tr>
							<th class="mvp-col-cb"><input type="checkbox" id="mvp-all" aria-label="<?php echo esc_attr__( 'Select all', 'wp-media-usage-checker' ); ?>" /></th>
							<th class="mvp-col-thumb"><?php esc_html_e( 'Preview', 'wp-media-usage-checker' ); ?></th>
							<th class="mvp-sortable" data-sort="title" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'File', 'wp-media-usage-checker' ); ?></button></th>
							<th class="mvp-sortable" data-sort="type" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Type', 'wp-media-usage-checker' ); ?></button></th>
							<th class="mvp-sortable" data-sort="size" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Size', 'wp-media-usage-checker' ); ?></button></th>
							<th class="mvp-sortable" data-sort="date" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Date', 'wp-media-usage-checker' ); ?></button></th>
							<th class="mvp-sortable" data-sort="access" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Last access', 'wp-media-usage-checker' ); ?></button></th>
							<th class="mvp-sortable" data-sort="hits" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Requests', 'wp-media-usage-checker' ); ?></button></th>
						<th class="mvp-sortable" data-sort="status" aria-sort="none"><button type="button" class="mvp-sort"><?php esc_html_e( 'Status and matches', 'wp-media-usage-checker' ); ?></button></th>
						</tr>
					</thead>
					<tbody id="mvp-rows"></tbody>
				</table>

				<div class="mvp-pager">
					<button type="button" class="button" id="mvp-prev">&lsaquo;</button>
					<span id="mvp-pageinfo"></span>
					<button type="button" class="button" id="mvp-next">&rsaquo;</button>
				</div>
			</div>

			<p class="mvp-footer">
				<?php
				/* translators: %s: Plugin-Version */
				echo esc_html( sprintf( __( 'Media Usage Checker, version %s', 'wp-media-usage-checker' ), MVP_VERSION ) );
				?>
			</p>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------ */
	/* AJAX                                                                */
	/* ------------------------------------------------------------------ */

	private function guard() {
		check_ajax_referer( 'mvp_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'wp-media-usage-checker' ) ), 403 );
		}
	}

	public function ajax_scan() {
		$this->guard();

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 60 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );

		$phase  = isset( $_POST['phase'] ) ? sanitize_key( wp_unslash( $_POST['phase'] ) ) : 'index';
		$cursor = isset( $_POST['cursor'] ) ? (int) $_POST['cursor'] : 0;
		$max    = isset( $_POST['max'] ) ? (int) $_POST['max'] : 0;
		$flags  = array(
			'revisions' => ! empty( $_POST['revisions'] ),
			'strict'    => ! empty( $_POST['strict'] ),
			'frontend'  => ! empty( $_POST['frontend'] ),
		);

		try {
			$scanner = new MVP_Scanner();
			wp_send_json_success( $scanner->run_step( $phase, $cursor, $max, $flags ) );
		} catch ( Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}
	}

	public function ajax_reset() {
		$this->guard();
		delete_option( MVP_Scanner::OPT_INDEX );
		delete_option( MVP_Scanner::OPT_REFS );
		delete_option( MVP_Scanner::OPT_STATE );
		wp_send_json_success();
	}

	public function ajax_results() {
		$this->guard();

		$filter = isset( $_POST['filter'] ) ? sanitize_key( wp_unslash( $_POST['filter'] ) ) : 'unused';
		$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$search = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$page   = isset( $_POST['page'] ) ? max( 1, (int) $_POST['page'] ) : 1;
		$hits   = isset( $_POST['hits'] ) ? sanitize_key( wp_unslash( $_POST['hits'] ) ) : '';
		$access = isset( $_POST['access'] ) ? sanitize_key( wp_unslash( $_POST['access'] ) ) : '';
		if ( ! in_array( $access, array( '', 'old', 'recent' ), true ) ) {
			$access = '';
		}
		if ( ! in_array( $hits, array( '', 'with', 'without' ), true ) ) {
			$hits = '';
		}

		if ( ! in_array( $filter, array( 'unused', 'used', 'all', 'quarantine' ), true ) ) {
			$filter = 'unused';
		}
		if ( ! in_array( $type, array( '', 'image', 'application', 'audio', 'video' ), true ) ) {
			$type = '';
		}

		list( $orderby, $order ) = $this->sort_args( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification

		$index = get_option( MVP_Scanner::OPT_INDEX, array() );
		$refs  = get_option( MVP_Scanner::OPT_REFS, array() );
		$ids   = $this->filtered_ids( $filter, $type, $search, $index, $refs, $orderby, $order, $hits, $access );

		$hitids = array();
		if ( MVP_Log::has_data() ) {
			$ld = MVP_Log::load();
			foreach ( $ids as $hid ) {
				if ( ! empty( $ld['ids'][ $hid ]['h'] ) ) {
					$hitids[] = (int) $hid;
				}
			}
		}

		// Non-movable candidates (duplicate, file missing): visible but not selectable.
		$blocked = array();
		$dropids = array();
		if ( 'unused' === $filter ) {
			$blocked = MVP_Access::blocked_all( $index, $refs );
			foreach ( $ids as $bid ) {
				if ( isset( $blocked[ $bid ] ) ) {
					$dropids[] = (int) $bid;
				}
			}
		}
		$selids = $dropids ? array_values( array_diff( array_map( 'intval', $ids ), $dropids ) ) : array_map( 'intval', $ids );

		$total = count( $ids );
		$pages = max( 1, (int) ceil( $total / self::PER_PAGE ) );
		$page  = min( $page, $pages );
		$slice = array_slice( $ids, ( $page - 1 ) * self::PER_PAGE, self::PER_PAGE );

		if ( $slice ) {
			_prime_post_caches( $slice, false, false );
		}

		$quarantine = MVP_Quarantine::items();
		$logdata    = MVP_Log::has_data() ? MVP_Log::load() : null;
		$html       = '';
		foreach ( $slice as $id ) {
			$html .= $this->render_row(
				$id,
				isset( $index[ $id ] ) ? (string) $index[ $id ] : '',
				isset( $refs[ $id ] ) ? $refs[ $id ] : null,
				isset( $quarantine[ $id ] ) ? $quarantine[ $id ] : null,
				$logdata,
				isset( $blocked[ $id ] ) ? $blocked[ $id ] : null
			);
		}
		if ( '' === $html ) {
			$html = '<tr><td colspan="9">' . esc_html__( 'No entries found.', 'wp-media-usage-checker' ) . '</td></tr>';
		}

		wp_send_json_success(
			array(
				'rows'    => $html,
				'ids'     => $selids,
				'dropids' => $dropids,
				'hitids'  => $hitids,
				'total'   => $total,
				'pages'   => $pages,
				'page'    => $page,
				'summary' => $this->render_summary(),
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* UpdraftPlus: exclude the quarantine folder from backups             */
	/* ------------------------------------------------------------------ */

	const UPDRAFT_OPT     = 'updraft_include_uploads_exclude';
	const UPDRAFT_DEFAULT = 'backup*,*backups,backwpup*,wp-clone,snapshots';

	public static function updraft_active() {
		return defined( 'UPDRAFTPLUS_DIR' ) || class_exists( 'UpdraftPlus' ) || false !== get_option( self::UPDRAFT_OPT, false );
	}

	private static function updraft_list() {
		$raw = (string) get_option( self::UPDRAFT_OPT, self::UPDRAFT_DEFAULT );
		return array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ), 'strlen' ) );
	}

	public static function updraft_excluded() {
		return in_array( MVP_Quarantine::DIR, self::updraft_list(), true );
	}

	public function ajax_updraft() {
		$this->guard();
		if ( ! self::updraft_active() ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wp-media-usage-checker' ) ), 400 );
		}

		$on   = ! empty( $_POST['on'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$list = array_values( array_diff( self::updraft_list(), array( MVP_Quarantine::DIR ) ) );
		if ( $on ) {
			$list[] = MVP_Quarantine::DIR;
		}
		update_option( self::UPDRAFT_OPT, implode( ',', $list ) );
		wp_send_json_success( array( 'on' => self::updraft_excluded() ) );
	}

	const BACKUP_HOOK = 'mvp_updraft_backup_run';

	/** Schedules an UpdraftPlus backup of the uploads folder (runs in WP-Cron). */
	public function ajax_updraft_backup() {
		$this->guard();
		if ( ! self::updraft_active() ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wp-media-usage-checker' ) ), 400 );
		}
		if ( get_transient( 'mvp_backup_lock' ) ) {
			wp_send_json_success( array( 'running' => true ) );
		}
		set_transient( 'mvp_backup_lock', 1, 10 * MINUTE_IN_SECONDS );
		wp_schedule_single_event( time(), self::BACKUP_HOOK );
		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
		wp_send_json_success( array( 'running' => false ) );
	}

	/** Cron handler: backup of the "uploads" entity only (no database). */
	public static function run_updraft_backup() {
		global $updraftplus;
		if ( is_object( $updraftplus ) && is_callable( array( $updraftplus, 'boot_backup' ) ) ) {
			$updraftplus->boot_backup( true, false, array( 'uploads' ) );
		}
	}

	/**
	 * Access log import: begin (file already imported?), rows, meta, reset.
	 */
	public function ajax_log() {
		$this->guard();

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 60 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );

		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';

		try {
			switch ( $op ) {
				case 'begin':
					$sig = isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : '';
					wp_send_json_success( array( 'already' => '' !== $sig && MVP_Log::has_file( $sig ) ) );
					break;

				case 'rows':
					$raw  = isset( $_POST['payload'] ) ? (string) wp_unslash( $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
					$data = json_decode( $raw, true );
					if ( ! is_array( $data ) || ! isset( $data['rows'] ) || ! is_array( $data['rows'] ) ) {
						wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wp-media-usage-checker' ) ), 400 );
					}
					wp_send_json_success( array( 'matched' => MVP_Log::add_rows( $data['rows'] ) ) );
					break;

				case 'meta':
					$sig = isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : '';
					MVP_Log::add_meta(
						isset( $_POST['lines'] ) ? (int) $_POST['lines'] : 0,
						isset( $_POST['min'] ) ? (int) $_POST['min'] : 0,
						isset( $_POST['max'] ) ? (int) $_POST['max'] : 0,
						$sig
					);
					wp_send_json_success();
					break;

				case 'reset':
					MVP_Log::reset();
					wp_send_json_success();
					break;
			}
		} catch ( Throwable $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 500 );
		}

		wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wp-media-usage-checker' ) ), 400 );
	}

	/**
	 * Bulk action: quarantine, restore, delete permanently.
	 */
	public function ajax_action() {
		$this->guard();

		$op  = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
		$ids = array_slice( array_values( array_unique( $ids ) ), 0, self::PER_PAGE );

		if ( ! in_array( $op, array( 'quarantine', 'restore', 'purge', 'dropentry' ), true ) || ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wp-media-usage-checker' ) ), 400 );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 60 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}

		$index = get_option( MVP_Scanner::OPT_INDEX, array() );
		$refs  = get_option( MVP_Scanner::OPT_REFS, array() );
		$ok    = 0;
		$fail  = array();

		$handled = array(); // IDs already handled via a duplicate group.

		foreach ( $ids as $id ) {
			if ( isset( $handled[ $id ] ) ) {
				++$ok;
				continue;
			}

			if ( 'quarantine' === $op && MVP_Quarantine::is_quarantined( $id ) ) {
				// Already moved via a duplicate group (e.g. in an earlier batch).
				++$ok;
				continue;
			}

			if ( 'quarantine' === $op ) {
				// Candidate and duplicate check: see MVP_Access::quarantine_candidate().
				$res = MVP_Access::quarantine_candidate( $id, $index, $refs );
			} elseif ( 'dropentry' === $op ) {
				// Only duplicates and entries without a file; the check happens here, freshly on the server.
				$b   = MVP_Access::blocked_one( $id, $index, $refs );
				$res = $b ? MVP_Access::drop_entry( $id, $b ) : new WP_Error( 'mvp_notblocked', __( 'Cannot delete: this medium is neither a duplicate of an item in use nor missing its file.', 'wp-media-usage-checker' ) );
			} elseif ( 'restore' === $op ) {
				$res = MVP_Quarantine::restore( $id );
			} else {
				$res = MVP_Quarantine::purge( $id );
			}

			if ( is_wp_error( $res ) ) {
				$fail[] = array(
					'id'      => $id,
					'message' => $res->get_error_message(),
				);
			} else {
				foreach ( (array) $res as $affected ) {
					$handled[ (int) $affected ] = true;
				}
				++$ok;
			}
		}

		MVP_Access::clear_blocked_cache();

		wp_send_json_success(
			array(
				'ok'   => $ok,
				'fail' => $fail,
			)
		);
	}

	/* ------------------------------------------------------------------ */
	/* Result preparation                                                  */
	/* ------------------------------------------------------------------ */

	private function filtered_ids( $filter, $type, $search, $index, $refs, $orderby = 'date', $order = 'desc', $hits = '', $access = '' ) {
		global $wpdb;

		$quarantine = MVP_Quarantine::items();
		$ids        = array();

		if ( 'quarantine' === $filter ) {
			$ids = array_map( 'intval', array_keys( $quarantine ) );
		}

		foreach ( 'quarantine' === $filter ? array() : (array) $index as $id => $file ) {
			if ( isset( $quarantine[ $id ] ) ) {
				continue; // Show media in quarantine only in the quarantine filter.
			}
			$has = isset( $refs[ $id ] );
			if ( 'unused' === $filter && $has ) {
				continue;
			}
			if ( 'used' === $filter && ! $has ) {
				continue;
			}
			$ids[] = (int) $id;
		}

		// Log counters: filter and sort by requests (only with imported log data).
		$log = MVP_Log::has_data() ? MVP_Log::load() : null;
		if ( $log && '' !== $hits ) {
			$ids = array_values(
				array_filter(
					$ids,
					function ( $id ) use ( $log, $hits ) {
						$h = isset( $log['ids'][ $id ]['h'] ) ? (int) $log['ids'][ $id ]['h'] : 0;
						return 'with' === $hits ? $h > 0 : 0 === $h;
					}
				)
			);
		}

		// Load data from the DB only when filtering or sorting by it.
		$data    = array();
		$need_db = '' !== $type || '' !== $search || in_array( $orderby, array( 'title', 'type', 'date' ), true );
		if ( $need_db ) {
			$needle = strtolower( $search );
			foreach ( array_chunk( $ids, 500 ) as $chunk ) {
				$in   = implode( ',', array_map( 'intval', $chunk ) );
				$rows = $wpdb->get_results( "SELECT ID, post_title, post_mime_type, post_date FROM {$wpdb->posts} WHERE ID IN ({$in})" ); // phpcs:ignore WordPress.DB.PreparedSQL
				foreach ( (array) $rows as $r ) {
					if ( '' !== $type && 0 !== strpos( (string) $r->post_mime_type, $type . '/' ) ) {
						continue;
					}
					if ( '' !== $needle ) {
						$hay = strtolower( $r->post_title . ' ' . ( isset( $index[ (int) $r->ID ] ) ? $index[ (int) $r->ID ] : '' ) );
						if ( false === strpos( $hay, $needle ) ) {
							continue;
						}
					}
					$data[ (int) $r->ID ] = array(
						'title' => (string) $r->post_title,
						'type'  => (string) $r->post_mime_type,
						'date'  => (string) $r->post_date,
					);
				}
			}
			$ids = array_keys( $data );
		}

		// Last access: determine only when filtering or sorting (stat() per file).
$acc = array();
$cfg = MVP_Access::settings();
if ( 'quarantine' !== $filter && ( '' !== $access || 'access' === $orderby ) ) {
	foreach ( array_chunk( $ids, 500 ) as $chunk ) {
		_prime_post_caches( $chunk, false, false );
		update_meta_cache( 'post', $chunk );
	}
	foreach ( $ids as $id ) {
		$acc[ $id ] = MVP_Access::last_access( $id, isset( $index[ $id ] ) ? (string) $index[ $id ] : '', $cfg['basis'] );
	}
	if ( '' !== $access ) {
		$cut = MVP_Access::cutoff( $cfg['months'] );
		$ids = array_values(
			array_filter(
				$ids,
				function ( $id ) use ( $acc, $access, $cut ) {
					$t = $acc[ $id ];
					if ( $t <= 0 ) {
						return false; // Unknown (e.g. file missing): neither old nor new.
					}
					return 'old' === $access ? $t < $cut : $t >= $cut;
				}
			)
		);
	}
}

// Determine file sizes only when sorting by size.
		$sizes = array();
		if ( 'size' === $orderby ) {
			$upload = wp_get_upload_dir();
			foreach ( $ids as $id ) {
				$file = isset( $index[ $id ] ) ? (string) $index[ $id ] : (string) get_post_meta( $id, '_wp_attached_file', true );
				$path = isset( $quarantine[ $id ] )
					? $upload['basedir'] . '/' . MVP_Quarantine::DIR . '/' . MVP_Quarantine::primary_of( $id ) . '/' . $file
					: $upload['basedir'] . '/' . $file;
				$sizes[ $id ] = ( '' !== $file && is_file( $path ) ) ? (int) filesize( $path ) : -1;
			}
		}

		$value = function ( $id ) use ( $orderby, $data, $sizes, $refs, $quarantine, $log, $acc ) {
			switch ( $orderby ) {
				case 'title':
					return isset( $data[ $id ] ) ? $data[ $id ]['title'] : '';
				case 'type':
					return isset( $data[ $id ] ) ? $data[ $id ]['type'] : '';
				case 'size':
					return isset( $sizes[ $id ] ) ? $sizes[ $id ] : -1;
				case 'access':
					return isset( $acc[ $id ] ) ? (int) $acc[ $id ] : 0;
				case 'hits':
					return isset( $log['ids'][ $id ] ) ? (int) $log['ids'][ $id ]['h'] * 1000 + min( 999, (int) $log['ids'][ $id ]['b'] ) : 0;
				case 'status':
					if ( isset( $quarantine[ $id ] ) ) {
						return (int) $quarantine[ $id ];
					}
					return isset( $refs[ $id ]['s'] ) ? count( $refs[ $id ]['s'] ) + ( empty( $refs[ $id ]['more'] ) ? 0 : 100 ) : 0;
				default:
					return isset( $data[ $id ] ) ? $data[ $id ]['date'] : '';
			}
		};

		usort(
			$ids,
			function ( $a, $b ) use ( $value, $order ) {
				$va = $value( $a );
				$vb = $value( $b );
				$c  = ( is_string( $va ) && is_string( $vb ) ) ? strnatcasecmp( $va, $vb ) : ( $va <=> $vb );
				if ( 0 === $c ) {
					return $b <=> $a; // Tie: newest ID first.
				}
				return 'asc' === $order ? $c : -$c;
			}
		);

		return $ids;
	}

	/**
	 * Read sort parameters from a request (allowed values only).
	 */
	private function sort_args( $src ) {
		$orderby = isset( $src['orderby'] ) ? sanitize_key( wp_unslash( $src['orderby'] ) ) : 'date';
		$order   = isset( $src['order'] ) ? sanitize_key( wp_unslash( $src['order'] ) ) : 'desc';
		if ( ! in_array( $orderby, array( 'title', 'type', 'size', 'date', 'status', 'hits', 'access' ), true ) ) {
			$orderby = 'date';
		}
		return array( $orderby, 'asc' === $order ? 'asc' : 'desc' );
	}

	private function render_summary() {
		$state = get_option( MVP_Scanner::OPT_STATE, array() );
		if ( empty( $state['summary'] ) ) {
			return '';
		}
		$s = $state['summary'];

		// Candidates live: no usage found and not (meanwhile) in quarantine.
		// The scan figure 'unused' also includes media that have been moved since.
		$candidates = (int) $s['unused'];
		$qitems     = MVP_Quarantine::items();
		$index      = get_option( MVP_Scanner::OPT_INDEX, array() );
		$refs       = get_option( MVP_Scanner::OPT_REFS, array() );
		if ( $qitems ) {
			foreach ( array_keys( $qitems ) as $qid ) {
				if ( isset( $index[ $qid ] ) && ! isset( $refs[ $qid ] ) ) {
					--$candidates;
				}
			}
			$candidates = max( 0, $candidates );
		}

		// Non-movable candidates (duplicate of a used entry, file missing) are not counted.
		$blocked  = MVP_Access::blocked_all( $index, $refs );
		$n_shared = 0;
		$n_miss   = 0;
		foreach ( $blocked as $b ) {
			if ( 'shared' === $b['code'] ) {
				++$n_shared;
			} else {
				++$n_miss;
			}
		}
		$candidates = max( 0, $candidates - count( $blocked ) );

		$items = array(
			__( 'Total unattached', 'wp-media-usage-checker' ) => number_format_i18n( (int) $s['total'] ),
			__( 'Still in use', 'wp-media-usage-checker' )     => number_format_i18n( (int) $s['used'] ),
			__( 'Candidates', 'wp-media-usage-checker' )             => number_format_i18n( $candidates ),
			__( 'Size of candidates (original files)', 'wp-media-usage-checker' ) => size_format( (int) $s['bytes'], 1 ),
			__( 'In quarantine', 'wp-media-usage-checker' )          => number_format_i18n( count( $qitems ) ),
			__( 'Quarantine size', 'wp-media-usage-checker' )   => size_format( MVP_Quarantine::total_size(), 1 ),
		);

		$fe_note = '';
		if ( ! empty( $state['frontend'] ) ) {
			$fe      = $state['frontend'];
			$fe_note = '<p class="description">' . esc_html(
				sprintf(
					/* translators: 1: pages, 2: stylesheets, 3: failed requests */
					__( 'Frontend scan: %1$s pages, %2$s stylesheets, %3$s failed requests', 'wp-media-usage-checker' ),
					number_format_i18n( (int) $fe['pages'] ),
					number_format_i18n( (int) $fe['css'] ),
					number_format_i18n( (int) $fe['errors'] )
				)
			) . '</p>';
		}

		$out = '<div class="mvp-cards">';
		foreach ( $items as $label => $value ) {
			$out .= '<div class="mvp-card"><strong>' . esc_html( $value ) . '</strong><span>' . esc_html( $label ) . '</span></div>';
		}
		$out .= '</div>';
		$out .= $fe_note;

		if ( $blocked ) {
			/* translators: 1: number of duplicates, 2: number of entries without a file */
			$out .= '<p class="description">' . esc_html( sprintf( __( 'Cannot be moved and not counted as candidates: %1$d duplicates of media in use, %2$d entries without a file.', 'wp-media-usage-checker' ), $n_shared, $n_miss ) ) . '</p>';
		}

		if ( ! empty( $state['finished'] ) ) {
			/* translators: %s: date and time of the scan */
			$out .= '<p class="description">' . esc_html( sprintf( __( 'Scan from %s', 'wp-media-usage-checker' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $state['finished'] ) ) ) . '</p>';
		}

		if ( MVP_Log::has_data() ) {
			$m      = MVP_Log::load();
			$m      = $m['meta'];
			$fmt    = get_option( 'date_format' );
			$period = ( $m['min'] && $m['max'] ) ? wp_date( $fmt, (int) $m['min'] ) . ' – ' . wp_date( $fmt, (int) $m['max'] ) : '–';
			/* translators: 1: period, 2: number of rows, 3: number of files */
			$out .= '<p class="description">' . esc_html( sprintf( __( 'Access log: period %1$s, %2$s lines from %3$s file(s)', 'wp-media-usage-checker' ), $period, number_format_i18n( (int) $m['lines'] ), number_format_i18n( count( $m['files'] ) ) ) ) . '</p>';
		}

		return $out;
	}

	/**
	 * Zelle „Abrufe“ (HTML, bereits escaped).
	 */
	private function render_hits( $logdata, $id ) {
		if ( ! $logdata ) {
			return '–';
		}
		$e = MVP_Log::entry( $logdata, $id );
		if ( ! $e || ( 0 === (int) $e['h'] && 0 === (int) $e['b'] ) ) {
			return '<span class="mvp-hits mvp-hits--none">0</span>';
		}

		$out = '<span class="mvp-hits">' . esc_html( number_format_i18n( (int) $e['h'] ) ) . '</span>';
		if ( $e['last'] > 0 ) {
			/* translators: %s: Datum des letzten Abrufs */
			$out .= '<br /><span class="description">' . esc_html( sprintf( __( 'last %s', 'wp-media-usage-checker' ), wp_date( get_option( 'date_format' ), (int) $e['last'] ) ) ) . '</span>';
		}
		if ( $e['own'] > 0 ) {
			/* translators: %s: number of requests from the site itself */
			$out .= '<br /><span class="mvp-ownwarn">' . esc_html( sprintf( __( '%s requests from the site itself – usage may not have been detected', 'wp-media-usage-checker' ), number_format_i18n( (int) $e['own'] ) ) ) . '</span>';
		}
		if ( ! empty( $e['ref'] ) ) {
			$refs = $e['ref'];
			arsort( $refs );
			$out .= '<ul class="mvp-refs">';
			foreach ( array_slice( $refs, 0, 3, true ) as $host => $n ) {
				$label = '-' === (string) $host ? __( 'no referrer (direct/app)', 'wp-media-usage-checker' ) : (string) $host;
				$out  .= '<li>' . esc_html( $label ) . ' <span class="description">(' . esc_html( number_format_i18n( (int) $n ) ) . ')</span></li>';
			}
			$out .= '</ul>';
		}
		if ( $e['b'] > 0 ) {
			/* translators: %s: Anzahl Bot-Abrufe */
			$out .= '<span class="description">' . esc_html( sprintf( __( '+ %s bot requests', 'wp-media-usage-checker' ), number_format_i18n( (int) $e['b'] ) ) ) . '</span>';
		}
		return $out;
	}

	private function render_access( $id, $file, $in_q, $missing ) {
	if ( $in_q || $missing || '' === $file ) {
		return '–';
	}
	$cfg = MVP_Access::settings();
	$t   = MVP_Access::last_access( $id, $file, $cfg['basis'] );
	if ( $t <= 0 ) {
		return '–';
	}
	$old = $t < MVP_Access::cutoff( $cfg['months'] );
	return '<span class="' . ( $old ? 'mvp-old' : 'mvp-recent' ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $t ) ) . '</span>';
}

/**
 * Einstellungen: Grenzwert, Datumsbasis, automatischer Lauf.
 */
private function render_access_box() {
	$set     = MVP_Access::settings();
	$last    = get_option( MVP_Auto::OPT_LAST );
	$running = (bool) get_option( MVP_Auto::OPT_PROGRESS );
	$unrel   = MVP_Access::atime_unreliable();
	$fmt     = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
	?>
	<div class="mvp-box" id="mvp-access-box">
		<h2><?php esc_html_e( 'Access date and automatic cleanup', 'wp-media-usage-checker' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Defines when a medium counts as “not accessed for a long time”. The “Access” filter in the results list uses this threshold. Combined with “No match found”, all unused and old media can be moved to quarantine at once.', 'wp-media-usage-checker' ); ?>
		</p>

		<?php if ( true === $unrel ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Note: for almost all sampled files the access date is not newer than the modification date. This suggests your server does not update access times (noatime) or the files were never served. In that case, better choose “Upload date” or “Modification date” as the basis.', 'wp-media-usage-checker' ); ?></p></div>
		<?php elseif ( false === $unrel ) : ?>
			<div class="notice notice-info inline"><p><?php esc_html_e( 'Access times appear to be updated on this server.', 'wp-media-usage-checker' ); ?></p></div>
		<?php endif; ?>
		<div class="notice notice-info inline"><p><?php esc_html_e( 'Note: Backups, virus scanners or sync tools read files and can update the access date. A CDN or cache serves files without the origin server reading them – then files look older than they are.', 'wp-media-usage-checker' ); ?></p></div>

		<p>
			<label>
				<?php esc_html_e( 'Threshold (months)', 'wp-media-usage-checker' ); ?>
				<input type="number" id="mvp-s-months" min="1" max="120" class="small-text" value="<?php echo (int) $set['months']; ?>" />
			</label>
			<label>
				<?php esc_html_e( 'Date basis', 'wp-media-usage-checker' ); ?>
				<select id="mvp-s-basis">
					<?php foreach ( MVP_Access::basis_labels() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $set['basis'], $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'The newest value across the original and all image sizes is used.', 'wp-media-usage-checker' ); ?></p>

		<p>
			<label>
				<input type="checkbox" id="mvp-s-auto"<?php checked( $set['auto'], 1 ); ?> />
				<?php esc_html_e( 'Automatically move to quarantine on a schedule (without confirmation)', 'wp-media-usage-checker' ); ?>
			</label>
			<br />
			<select id="mvp-s-interval">
				<option value="daily"<?php selected( $set['auto_interval'], 'daily' ); ?>><?php esc_html_e( 'Daily', 'wp-media-usage-checker' ); ?></option>
				<option value="weekly"<?php selected( $set['auto_interval'], 'weekly' ); ?>><?php esc_html_e( 'Weekly', 'wp-media-usage-checker' ); ?></option>
			</select>
			<label>
				<?php esc_html_e( 'Max. files per run', 'wp-media-usage-checker' ); ?>
				<input type="number" id="mvp-s-limit" min="1" max="2000" class="small-text" value="<?php echo (int) $set['auto_limit']; ?>" />
			</label>
		</p>
		<p class="description"><?php esc_html_e( 'Each run rescans the media library (strict mode) and only moves media with no match found whose last access is older than the threshold. Nothing is ever permanently deleted. Results of a manual scan are overwritten in the process.', 'wp-media-usage-checker' ); ?></p>

		<p>
			<button type="button" class="button button-primary" id="mvp-s-save"><?php esc_html_e( 'Save settings', 'wp-media-usage-checker' ); ?></button>
			<span id="mvp-s-msg" class="description"></span>
		</p>

		<?php if ( $running ) : ?>
			<p class="description"><?php esc_html_e( 'An automatic scan is currently running (it continues in the background).', 'wp-media-usage-checker' ); ?></p>
		<?php endif; ?>
		<?php if ( is_array( $last ) && ! empty( $last['time'] ) ) : ?>
			<p class="description">
				<?php
				if ( ! empty( $last['error'] ) ) {
					/* translators: 1: date and time, 2: error message */
					echo esc_html( sprintf( __( 'Last automatic run: %1$s – error: %2$s', 'wp-media-usage-checker' ), wp_date( $fmt, (int) $last['time'] ), (string) $last['error'] ) );
				} else {
					/* translators: 1: date and time, 2: moved media, 3: failed */
					echo esc_html( sprintf( __( 'Last automatic run: %1$s – moved: %2$d, failed: %3$d', 'wp-media-usage-checker' ), wp_date( $fmt, (int) $last['time'] ), (int) $last['moved'], (int) $last['failed'] ) );
					if ( ! empty( $last['skipped'] ) ) {
						/* translators: %d: number of skipped, non-movable media */
						echo esc_html( ' ' . sprintf( __( '(%d non-movable skipped)', 'wp-media-usage-checker' ), (int) $last['skipped'] ) );
					}
				}
				?>
			</p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Einstellungen speichern (Grenzwert, Datumsbasis, Automatik).
 */
public function ajax_settings() {
	$this->guard();

	$in = array(
		'months'        => isset( $_POST['months'] ) ? absint( $_POST['months'] ) : 12,
		'basis'         => isset( $_POST['basis'] ) ? sanitize_key( wp_unslash( $_POST['basis'] ) ) : 'newest',
		'auto'          => ! empty( $_POST['auto'] ) ? 1 : 0,
		'auto_interval' => isset( $_POST['auto_interval'] ) ? sanitize_key( wp_unslash( $_POST['auto_interval'] ) ) : 'weekly',
		'auto_limit'    => isset( $_POST['auto_limit'] ) ? absint( $_POST['auto_limit'] ) : 200,
	);

	$saved = MVP_Access::save( $in );
	MVP_Auto::reschedule();
	wp_send_json_success( $saved );
}

private function render_row( $id, $file, $ref, $quarantined = null, $logdata = null, $blocked = null ) {
		$post = get_post( $id );
		if ( ! $post ) {
			return '';
		}
		$in_q = null !== $quarantined;
		if ( '' === $file ) {
			$file = (string) get_post_meta( $id, '_wp_attached_file', true );
		}

		$upload = wp_get_upload_dir();
		$path   = '' !== $file ? $upload['basedir'] . '/' . $file : '';
		if ( $in_q ) {
			$path = $upload['basedir'] . '/' . MVP_Quarantine::DIR . '/' . MVP_Quarantine::primary_of( $id ) . '/' . $file;
		}
		$missing = ( '' !== $path && ! is_file( $path ) );
		if ( '' === $path ) {
			$size = '–';
		} elseif ( $missing ) {
			$size = __( 'File missing', 'wp-media-usage-checker' );
		} else {
			$size = size_format( (int) filesize( $path ), 1 );
		}
		$edit   = get_edit_post_link( $id );
		$title  = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'wp-media-usage-checker' );

		$thumb = $in_q ? '<span class="dashicons dashicons-lock"></span>' : wp_get_attachment_image( $id, array( 60, 60 ), true, array( 'loading' => 'lazy' ) );

		$out  = '<tr>';
		$out .= '<td class="mvp-col-cb"><input type="checkbox" class="mvp-cb" value="' . (int) $id . '"' . ( $blocked ? ' disabled="disabled"' : '' ) . ' /></td>';
		$out .= '<td class="mvp-col-thumb">' . $thumb . '</td>';
		$out .= '<td><strong>' . ( $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</strong>';
		$out .= '<br /><code>' . esc_html( $file ) . '</code>';
		$out .= '<br /><span class="description">ID ' . (int) $id . '</span></td>';
		$out .= '<td>' . esc_html( (string) $post->post_mime_type ) . '</td>';
		$out .= '<td' . ( $missing ? ' class="mvp-missing"' : '' ) . '>' . esc_html( $size ) . '</td>';
		$out .= '<td>' . esc_html( mysql2date( get_option( 'date_format' ), $post->post_date ) ) . '</td>';
		$out .= '<td class="mvp-col-access">' . $this->render_access( $id, $file, $in_q, $missing ) . '</td>';
		$out .= '<td class="mvp-col-hits">' . $this->render_hits( $logdata, $id ) . '</td>';
		$out .= '<td>';

		if ( $in_q ) {
			$out .= '<span class="mvp-badge mvp-badge--quarantine">' . esc_html__( 'In quarantine', 'wp-media-usage-checker' ) . '</span>';
			if ( $quarantined > 0 ) {
				/* translators: %s: date of the move to quarantine */
				$out .= '<br /><span class="description">' . esc_html( sprintf( __( 'since %s', 'wp-media-usage-checker' ), wp_date( get_option( 'date_format' ), (int) $quarantined ) ) ) . '</span>';
			}
		} elseif ( empty( $ref['s'] ) ) {
			$out .= '<span class="mvp-badge mvp-badge--unused">' . esc_html__( 'No match found', 'wp-media-usage-checker' ) . '</span>';
			if ( $blocked ) {
				$out .= '<br /><span class="mvp-badge mvp-badge--blocked">';
				if ( 'shared' === $blocked['code'] ) {
					$other = get_edit_post_link( (int) $blocked['other'] );
					/* translators: %d: ID of the used media entry with the same file */
					$txt   = sprintf( __( 'Duplicate of #%d', 'wp-media-usage-checker' ), (int) $blocked['other'] );
					$out  .= $other ? '<a href="' . esc_url( $other ) . '">' . esc_html( $txt ) . '</a>' : esc_html( $txt );
				} else {
					$out .= esc_html__( 'File missing', 'wp-media-usage-checker' );
				}
				$out .= '</span><br /><span class="description">' . esc_html( 'shared' === $blocked['code'] ? __( 'Cannot be moved: the file is needed by an item in use.', 'wp-media-usage-checker' ) : __( 'Cannot be moved: nothing is left on the server.', 'wp-media-usage-checker' ) ) . '</span>';
				$out .= '<br /><button type="button" class="button-link button-link-delete mvp-drop" data-id="' . (int) $id . '">' . esc_html__( 'Delete entry only', 'wp-media-usage-checker' ) . '</button>';
			}
		} else {
			$out .= '<span class="mvp-badge mvp-badge--used">' . esc_html__( 'In use', 'wp-media-usage-checker' ) . '</span>';
			$out .= '<ul class="mvp-refs">';
			foreach ( array_keys( $ref['s'] ) as $label ) {
				$out .= '<li>' . $this->render_ref( (string) $label ) . '</li>';
			}
			if ( ! empty( $ref['more'] ) ) {
				$out .= '<li class="description">' . esc_html__( '… and more matches', 'wp-media-usage-checker' ) . '</li>';
			}
			$out .= '</ul>';
		}

		$out .= '</td></tr>';
		return $out;
	}

	/**
	 * Readable representation of a finding (HTML, already escaped).
	 */
	private function render_ref( $label ) {
		$label = (string) $label;
		$part  = explode( ':', $label, 3 );
		$type  = $part[0];

		if ( 'o' === $type ) {
			$name = (string) substr( $label, 2 );
			$hint = ( 0 === strpos( $name, 'avia' ) || false !== stripos( $name, 'enfold' ) ) ? ' ' . esc_html__( '(Enfold)', 'wp-media-usage-checker' ) : '';
			return esc_html__( 'Option:', 'wp-media-usage-checker' ) . ' <code>' . esc_html( $name ) . '</code>' . $hint;
		}

		$oid = isset( $part[1] ) ? (int) $part[1] : 0;
		$sub = isset( $part[2] ) ? $part[2] : '';

		if ( 'p' === $type || 'm' === $type ) {
			$post = get_post( $oid );
			if ( ! $post ) {
				/* translators: %d: post ID */
				return esc_html( sprintf( __( 'Post #%d (no longer exists)', 'wp-media-usage-checker' ), $oid ) );
			}
			$pt_obj   = get_post_type_object( $post->post_type );
			$pt_label = $pt_obj ? $pt_obj->labels->singular_name : $post->post_type;
			$title    = '' !== $post->post_title ? $post->post_title : '#' . $oid;
			$edit     = get_edit_post_link( $oid );
			$link     = $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title );

			if ( 'p' === $type ) {
				$where = array(
					'c' => __( 'Content', 'wp-media-usage-checker' ),
					'e' => __( 'Excerpt', 'wp-media-usage-checker' ),
					'f' => __( 'Content (filtered)', 'wp-media-usage-checker' ),
				);
				$w     = isset( $where[ $sub ] ) ? $where[ $sub ] : $sub;
				return esc_html( $pt_label ) . ': ' . $link . ' <span class="description">(' . esc_html( $w ) . ')</span>';
			}

			return esc_html( $pt_label ) . ': ' . $link . ' <span class="description">(' . esc_html__( 'Meta:', 'wp-media-usage-checker' ) . ' <code>' . esc_html( $sub ) . '</code>)</span>';
		}

		if ( 't' === $type ) {
			$term = get_term( $oid );
			$name = ( $term && ! is_wp_error( $term ) ) ? $term->name : '#' . $oid;
			return esc_html__( 'Category/term:', 'wp-media-usage-checker' ) . ' ' . esc_html( $name ) . ' <span class="description">(<code>' . esc_html( $sub ) . '</code>)</span>';
		}

		if ( 'w' === $type ) {
			return esc_html__( 'Frontend:', 'wp-media-usage-checker' ) . ' <code>' . esc_html( (string) substr( $label, 2 ) ) . '</code>';
		}

		if ( 'u' === $type ) {
			$user = get_userdata( $oid );
			$name = $user ? $user->display_name : '#' . $oid;
			return esc_html__( 'User:', 'wp-media-usage-checker' ) . ' ' . esc_html( $name ) . ' <span class="description">(<code>' . esc_html( $sub ) . '</code>)</span>';
		}

		return esc_html( $label );
	}

	/* ------------------------------------------------------------------ */
	/* CSV-Export                                                          */
	/* ------------------------------------------------------------------ */

	/**
	 * ZIP download of selected media in quarantine (POST from the admin page).
	 * Sets a cookie "mvp_dl_<token>" as soon as the file is sent, so the page knows the download has begun.
	 */
	public function download_zip() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'wp-media-usage-checker' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mvp_download' );

		if ( ! class_exists( 'ZipArchive' ) ) {
			wp_die( esc_html__( 'ZIP support (ZipArchive) is not available on this server.', 'wp-media-usage-checker' ) );
		}

		$ids = isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array();
		$ids = array_slice( array_values( array_unique( $ids ) ), 0, 500 );
		$tok = isset( $_POST['token'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_POST['token'] ) ) : '';

		$files = MVP_Quarantine::download_files( $ids );
		if ( ! $files ) {
			wp_die( esc_html__( 'No files found in quarantine for the selection.', 'wp-media-usage-checker' ) );
		}

		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		wp_raise_memory_limit( 'admin' );

		$tmp = wp_tempnam( 'mvp-media.zip' );
		$zip = new ZipArchive();
		if ( ! $tmp || true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			wp_die( esc_html__( 'Could not create the ZIP file.', 'wp-media-usage-checker' ) );
		}
		foreach ( $files as $rel => $abs ) {
			$zip->addFile( $abs, $rel );
		}
		$ok = $zip->close();
		if ( ! $ok || ! is_file( $tmp ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
			wp_die( esc_html__( 'Could not create the ZIP file.', 'wp-media-usage-checker' ) );
		}

		while ( ob_get_level() ) {
			ob_end_clean();
		}
		if ( '' !== $tok ) {
			setcookie( 'mvp_dl_' . $tok, '1', time() + 300, '/' );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="media-usage-checker-' . gmdate( 'Ymd-His' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions
		exit;
	}

	public function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'wp-media-usage-checker' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mvp_export' );

		$filter = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'unused';
		$type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
		$search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';
		$hits   = isset( $_GET['hits'] ) ? sanitize_key( wp_unslash( $_GET['hits'] ) ) : '';
		$access = isset( $_GET['access'] ) ? sanitize_key( wp_unslash( $_GET['access'] ) ) : '';
		if ( ! in_array( $access, array( '', 'old', 'recent' ), true ) ) {
			$access = '';
		}
		if ( ! in_array( $filter, array( 'unused', 'used', 'all', 'quarantine' ), true ) ) {
			$filter = 'unused';
		}
		if ( ! in_array( $type, array( '', 'image', 'application', 'audio', 'video' ), true ) ) {
			$type = '';
		}
		if ( ! in_array( $hits, array( '', 'with', 'without' ), true ) ) {
			$hits = '';
		}

		list( $orderby, $order ) = $this->sort_args( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification

		$index = get_option( MVP_Scanner::OPT_INDEX, array() );
		$refs  = get_option( MVP_Scanner::OPT_REFS, array() );
		$ids   = $this->filtered_ids( $filter, $type, $search, $index, $refs, $orderby, $order, $hits, $access );
		$log   = MVP_Log::has_data() ? MVP_Log::load() : null;

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="medien-verwendung-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$head = array(
				'ID',
				__( 'Title', 'wp-media-usage-checker' ),
				__( 'File', 'wp-media-usage-checker' ),
				'URL',
				__( 'Type', 'wp-media-usage-checker' ),
				__( 'Size', 'wp-media-usage-checker' ) . ' (Bytes)',
				__( 'Date', 'wp-media-usage-checker' ),
				__( 'Status', 'wp-media-usage-checker' ),
				__( 'Matches', 'wp-media-usage-checker' ),
				__( 'Last access', 'wp-media-usage-checker' ),
		);
		if ( $log ) {
			$head[] = __( 'Requests (excluding bots)', 'wp-media-usage-checker' );
			$head[] = __( 'Requests (bots)', 'wp-media-usage-checker' );
			$head[] = __( 'Last requested', 'wp-media-usage-checker' );
			$head[] = __( 'Referrer', 'wp-media-usage-checker' );
		}
		$this->csv_row( $out, $head );

		$upload = wp_get_upload_dir();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$file  = isset( $index[ $id ] ) ? (string) $index[ $id ] : '';
			$path  = '' !== $file ? $upload['basedir'] . '/' . $file : '';
			$bytes = ( '' !== $path && is_file( $path ) ) ? (int) filesize( $path ) : '';
			$has   = ! empty( $refs[ $id ]['s'] );
			$where = $has ? implode( ' | ', array_map( array( $this, 'plain_ref' ), array_keys( $refs[ $id ]['s'] ) ) ) : '';
			$lt    = ( '' !== $file ) ? MVP_Access::last_access( $id, $file, MVP_Access::settings()['basis'] ) : 0;

			$cells = array(
					$id,
					$post->post_title,
					$file,
					wp_get_attachment_url( $id ),
					$post->post_mime_type,
					$bytes,
					$post->post_date,
					'quarantine' === $filter ? __( 'In quarantine', 'wp-media-usage-checker' ) : ( $has ? __( 'In use', 'wp-media-usage-checker' ) : __( 'No match found', 'wp-media-usage-checker' ) ),
					$where,
						( $lt > 0 ) ? gmdate( 'Y-m-d', $lt ) : '',
			);
			if ( $log ) {
				$e     = MVP_Log::entry( $log, $id );
				$rlist = array();
				if ( $e ) {
					$rr = (array) $e['ref'];
					arsort( $rr );
					foreach ( $rr as $host => $n ) {
						$rlist[] = ( '-' === (string) $host ? '(' . __( 'no referrer', 'wp-media-usage-checker' ) . ')' : $host ) . ' (' . $n . ')';
					}
					if ( $e['own'] > 0 ) {
						$rlist[] = '(' . __( 'own site', 'wp-media-usage-checker' ) . ') (' . $e['own'] . ')';
					}
				}
				$cells[] = $e ? (int) $e['h'] : 0;
				$cells[] = $e ? (int) $e['b'] : 0;
				$cells[] = ( $e && $e['last'] > 0 ) ? gmdate( 'Y-m-d', (int) $e['last'] ) : '';
				$cells[] = implode( ' | ', $rlist );
			}
			$this->csv_row( $out, $cells );
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	private function plain_ref( $label ) {
		return trim( wp_strip_all_tags( html_entity_decode( $this->render_ref( (string) $label ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	private function csv_row( $handle, array $cells ) {
		$clean = array();
		foreach ( $cells as $c ) {
			$c = (string) $c;
			// Protection against CSV injection in spreadsheets.
			if ( '' !== $c && in_array( $c[0], array( '=', '+', '-', '@' ), true ) ) {
				$c = "'" . $c;
			}
			$clean[] = $c;
		}
		fputcsv( $handle, $clean, ';' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}
