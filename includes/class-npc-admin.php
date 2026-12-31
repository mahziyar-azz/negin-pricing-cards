<?php
/**
 * Persian RTL multi-variation admin dashboard and live preview editor.
 *
 * Registers the top-level admin menu, conditionally enqueues admin assets only
 * on this plugin's screen, handles nonce- and capability-protected `admin-post.php`
 * CRUD actions, and renders the dashboard and stacked live-preview editor.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin controller for managing pricing card variations and settings.
 *
 * @since 0.1.0-beta.1
 */
class NPC_Admin {

	/**
	 * Top-level admin page slug.
	 */
	private const PAGE_SLUG = 'negin-pricing-cards';

	/**
	 * Hook suffix returned by add_menu_page.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Register admin menu, asset enqueue, form action, and plugin action link hooks.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		add_action( 'admin_post_npc_save_variation', array( $this, 'handle_save_variation' ) );
		add_action( 'admin_post_npc_set_active_variation', array( $this, 'handle_set_active' ) );
		add_action( 'admin_post_npc_duplicate_variation', array( $this, 'handle_duplicate' ) );
		add_action( 'admin_post_npc_delete_variation', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_npc_reset_defaults', array( $this, 'handle_reset_defaults' ) );

		add_filter(
			'plugin_action_links_' . plugin_basename( NPC_PLUGIN_FILE ),
			array( $this, 'add_plugin_action_link' )
		);
	}

	/**
	 * Prepend a shortcut link on the WordPress Plugins list screen.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<int, string> $links Existing plugin action links.
	 * @return array<int, string> Updated action links.
	 */
	public function add_plugin_action_link( array $links ): array {
		$url = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">مدیریت طرح‌ها</a>' );
		return $links;
	}

	/**
	 * Register the Persian RTL top-level admin menu item (`manage_options`).
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function add_menu_page(): void {
		$this->hook_suffix = (string) add_menu_page(
			'کارت‌های تعرفه نگین',
			'کارت‌های تعرفه',
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-grid-view',
			58
		);
	}

	/**
	 * Enqueue admin stylesheets, media picker, and live preview script strictly on this screen.
	 *
	 * Localizes gem icon URLs, font definitions, and color presets via `npcAdminData`.
	 *
	 * @since  0.1.0-beta.1
	 * @param  string $hook Current admin screen hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		NPC_Shortcode::register_frontend_assets();
		wp_enqueue_style( 'npc-font-iransans' );
		wp_enqueue_style( 'npc-font-yekanbakh' );
		wp_enqueue_style( 'npc-font-lalezar' );
		wp_enqueue_style( 'npc-cards' );

		$admin_css = NPC_PLUGIN_DIR . 'assets/css/admin.css';
		$admin_js  = NPC_PLUGIN_DIR . 'assets/js/admin.js';

		wp_enqueue_style(
			'npc-admin',
			NPC_PLUGIN_URL . 'assets/css/admin.css',
			array( 'npc-cards' ),
			file_exists( $admin_css ) ? (string) filemtime( $admin_css ) : NPC_VERSION
		);

		wp_enqueue_media();

		wp_enqueue_script(
			'npc-admin',
			NPC_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			file_exists( $admin_js ) ? (string) filemtime( $admin_js ) : NPC_VERSION,
			true
		);

		wp_localize_script(
			'npc-admin',
			'npcAdminData',
			array(
				'gems'    => NPC_Defaults::get_gem_icons(),
				'fonts'   => NPC_Defaults::get_fonts(),
				'presets' => NPC_Defaults::get_color_presets(),
			)
		);
	}

	/**
	 * Handle `admin_post_npc_save_variation` to create or update a variation.
	 *
	 * Requires `manage_options` and valid `npc_save_variation_nonce` nonce.
	 * Input sanitization is delegated to `NPC_Repository::sanitize_variation()`.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function handle_save_variation(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'npc_save_variation_nonce' );

		$raw = isset( $_POST['npc_variation'] ) && is_array( $_POST['npc_variation'] )
			? wp_unslash( $_POST['npc_variation'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field-by-field in NPC_Repository::sanitize_variation().
			: array();

		$saved = NPC_Repository::save_variation( $raw );

		if ( ! empty( $_POST['npc_make_active'] ) ) {
			NPC_Repository::set_active_variation( (string) $saved['id'] );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE_SLUG,
					'view'       => 'edit',
					'id'         => $saved['id'],
					'npc_notice' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle `admin_post_npc_set_active_variation` to switch the Main (Active) Design.
	 *
	 * Requires `manage_options` and per-variation nonce `npc_set_active_{id}`.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function handle_set_active(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}

		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( (string) $_GET['id'] ) ) : '';
		check_admin_referer( 'npc_set_active_' . $id );

		$ok = NPC_Repository::set_active_variation( $id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE_SLUG,
					'npc_notice' => $ok ? 'activated' : 'error',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle `admin_post_npc_duplicate_variation` to clone an existing variation.
	 *
	 * Requires `manage_options` and per-variation nonce `npc_duplicate_{id}`.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function handle_duplicate(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}

		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( (string) $_GET['id'] ) ) : '';
		check_admin_referer( 'npc_duplicate_' . $id );

		$copy = NPC_Repository::duplicate_variation( $id );
		if ( $copy ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'       => self::PAGE_SLUG,
						'view'       => 'edit',
						'id'         => $copy['id'],
						'npc_notice' => 'duplicated',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE_SLUG,
					'npc_notice' => 'error',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle `admin_post_npc_delete_variation` to remove a variation (retains at least one).
	 *
	 * Requires `manage_options` and per-variation nonce `npc_delete_{id}`.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function handle_delete(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}

		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( (string) $_GET['id'] ) ) : '';
		check_admin_referer( 'npc_delete_' . $id );

		$ok = NPC_Repository::delete_variation( $id );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE_SLUG,
					'npc_notice' => $ok ? 'deleted' : 'cannot_delete_last',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle `admin_post_npc_reset_defaults` to restore starter variation(s).
	 *
	 * Requires `manage_options` and valid `npc_reset_defaults_nonce` nonce.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function handle_reset_defaults(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی غیرمجاز.' );
		}
		check_admin_referer( 'npc_reset_defaults_nonce' );

		NPC_Repository::reset_defaults();
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE_SLUG,
					'npc_notice' => 'reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Route and render either the variations dashboard or the variation editor.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( (string) $_GET['view'] ) ) : 'list';
		$id   = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( (string) $_GET['id'] ) ) : '';

		echo '<div class="wrap npc-admin-wrap" dir="rtl">';
		$this->render_notices();

		if ( 'edit' === $view || 'new' === $view ) {
			$is_new = 'new' === $view;
			if ( $is_new ) {
				$starter            = NPC_Defaults::get_starter_variations();
				$template_variation = reset( $starter );
				$template_variation['id']   = 'design-' . wp_generate_password( 5, false, false );
				$template_variation['name'] = 'طرح جدید ' . wp_date( 'Y-m-d' );
				$this->render_editor( $template_variation, true );
			} else {
				$variation = NPC_Repository::get_variation( $id );
				if ( null === $variation ) {
					echo '<div class="notice notice-error"><p>طرح مورد نظر پیدا نشد.</p></div>';
					$this->render_dashboard();
				} else {
					$this->render_editor( $variation, false );
				}
			}
		} else {
			$this->render_dashboard();
		}

		echo '</div>';
	}

	/**
	 * Render dismissible Persian status notices based on the `npc_notice` query param.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	private function render_notices(): void {
		$notice = isset( $_GET['npc_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['npc_notice'] ) ) : '';
		if ( '' === $notice ) {
			return;
		}

		$messages = array(
			'saved'              => array( 'success', 'تغییرات طرح ذخیره شد و کش WP Rocket پاک‌سازی گردید.' ),
			'activated'          => array( 'success', 'طرح فعال اصلی با موفقیت تغییر کرد و کش پاک‌سازی شد.' ),
			'duplicated'         => array( 'success', 'یک کپی از طرح ایجاد شد؛ اکنون می‌توانید آن را ویرایش کنید.' ),
			'deleted'            => array( 'success', 'طرح با موفقیت حذف شد.' ),
			'cannot_delete_last' => array( 'warning', 'امکان حذف آخرین طرح باقی‌مانده وجود ندارد.' ),
			'reset'              => array( 'success', 'طرح پیش‌فرض نگین بازگردانی شد.' ),
			'error'              => array( 'error', 'عملیات انجام نشد. لطفاً دوباره تلاش کنید.' ),
		);

		if ( ! isset( $messages[ $notice ] ) ) {
			return;
		}

		list( $type, $text ) = $messages[ $notice ];
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $text )
		);
	}

	/**
	 * Render the saved variations dashboard with swatches, shortcodes, and quick actions.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	private function render_dashboard(): void {
		$variations = NPC_Repository::get_all_variations();
		$active_id  = NPC_Repository::get_active_variation_id();
		$layouts    = NPC_Defaults::get_layouts();
		$new_url    = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&view=new' );
		?>
		<div class="npc-hero">
			<div class="npc-hero-text">
				<div class="npc-hero-title-row">
					<h1>کارت‌های تعرفه نگین</h1>
				</div>
				<p>چندین طرح مختلف بسازید، پیش‌نمایش هرکدام را ببینید و هر زمان خواستید طرح فعال اصلی سایت را تغییر دهید. بارگذاری کاملاً شرطی و سازگار با WP Rocket.</p>
			</div>
			<div class="npc-hero-actions">
				<a href="<?php echo esc_url( $new_url ); ?>" class="button button-primary button-hero">+ ایجاد طرح جدید</a>
			</div>
		</div>

		<div class="npc-shortcode-strip">
			<span class="npc-strip-label">شورت‌کد نمایش طرح فعال اصلی:</span>
			<code id="npc-main-sc">[negin_pricing_cards]</code>
			<button type="button" class="button button-small npc-copy-btn" data-copy-text="[negin_pricing_cards]">کپی</button>
			<span class="npc-strip-sep">|</span>
			<span class="npc-strip-hint">برای لندینگ‌های خاص: <code>[negin_pricing_cards id="slug"]</code> یا <code>columns="2"</code> یا <code>theme="dark"</code></span>
		</div>

		<div class="npc-variations-grid">
			<?php foreach ( $variations as $vid => $variation ) : ?>
				<?php
				$is_active    = ( $vid === $active_id );
				$edit_url     = admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&view=edit&id=' . urlencode( $vid ) );
				$activate_url = wp_nonce_url(
					admin_url( 'admin-post.php?action=npc_set_active_variation&id=' . urlencode( $vid ) ),
					'npc_set_active_' . $vid
				);
				$dup_url      = wp_nonce_url(
					admin_url( 'admin-post.php?action=npc_duplicate_variation&id=' . urlencode( $vid ) ),
					'npc_duplicate_' . $vid
				);
				$del_url      = wp_nonce_url(
					admin_url( 'admin-post.php?action=npc_delete_variation&id=' . urlencode( $vid ) ),
					'npc_delete_' . $vid
				);

				$light        = $variation['colors']['light'] ?? NPC_Defaults::get_default_light_colors();
				$dark         = $variation['colors']['dark'] ?? NPC_Defaults::get_default_dark_colors();
				$layout_key   = (string) ( $variation['layout'] ?? 'boxed_features' );
				$layout_label = $layouts[ $layout_key ]['label'] ?? $layout_key;
				$plan_count   = count( is_array( $variation['plans'] ?? null ) ? $variation['plans'] : array() );
				$sc           = '[negin_pricing_cards id="' . $vid . '"]';
				?>
				<article class="npc-var-card<?php echo $is_active ? ' is-active' : ''; ?>">
					<div class="npc-var-swatches">
						<span class="npc-swatch-mini" style="background: <?php echo esc_attr( (string) $light['card_bg'] ); ?>; border-color: <?php echo esc_attr( (string) $light['card_border'] ); ?>;">
							<i style="background: <?php echo esc_attr( (string) $light['btn_bg'] ); ?>;"></i>
							<i style="background: <?php echo esc_attr( (string) $light['check_bg'] ); ?>;"></i>
							<i style="background: <?php echo esc_attr( (string) $light['ribbon_bg'] ); ?>;"></i>
						</span>
						<span class="npc-swatch-mini" style="background: <?php echo esc_attr( (string) $dark['card_bg'] ); ?>; border-color: <?php echo esc_attr( (string) $dark['card_border'] ); ?>;">
							<i style="background: <?php echo esc_attr( (string) $dark['btn_bg'] ); ?>;"></i>
							<i style="background: <?php echo esc_attr( (string) $dark['check_bg'] ); ?>;"></i>
						</span>
						<?php if ( $is_active ) : ?>
							<span class="npc-active-badge">✓ طرح فعال اصلی</span>
						<?php endif; ?>
					</div>

					<div class="npc-var-body">
						<h2><?php echo esc_html( (string) $variation['name'] ); ?></h2>
						<div class="npc-var-meta">
							<span><?php echo esc_html( $layout_label ); ?></span>
							<span>•</span>
							<span><?php echo esc_html( $plan_count . ' کارت' ); ?></span>
							<span>•</span>
							<span><?php echo esc_html( (int) ( $variation['columns'] ?? 3 ) . ' ستون' ); ?></span>
						</div>

						<div class="npc-var-sc-row">
							<code><?php echo esc_html( $sc ); ?></code>
							<button type="button" class="button button-small npc-copy-btn" data-copy-text="<?php echo esc_attr( $sc ); ?>">کپی</button>
						</div>
					</div>

					<div class="npc-var-footer">
						<a href="<?php echo esc_url( $edit_url ); ?>" class="button button-primary">ویرایش و پیش‌نمایش</a>
						<?php if ( ! $is_active ) : ?>
							<a href="<?php echo esc_url( $activate_url ); ?>" class="button">انتخاب به عنوان طرح اصلی</a>
						<?php endif; ?>
						<a href="<?php echo esc_url( $dup_url ); ?>" class="button button-small">کپی طرح</a>
						<?php if ( count( $variations ) > 1 ) : ?>
							<a href="<?php echo esc_url( $del_url ); ?>" class="button button-small npc-btn-danger" onclick="return confirm('آیا از حذف این طرح مطمئن هستید؟');">حذف</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<div class="npc-dashboard-bottom">
			<span class="npc-hint">نسخه افزونه: <strong><?php echo esc_html( NPC_VERSION ); ?></strong></span>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="npc-inline-form">
				<input type="hidden" name="action" value="npc_reset_defaults">
				<?php wp_nonce_field( 'npc_reset_defaults_nonce' ); ?>
				<button type="submit" class="button-link-delete" onclick="return confirm('تمام طرح‌های ذخیره شده حذف و طرح پیش‌فرض بازگردانی می‌شود. ادامه می‌دهید؟');">
					بازگردانی به طرح پیش‌فرض نگین
				</button>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the variation editor with stacked controls and full-width Live Preview.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed> $variation Variation data being created or edited.
	 * @param  bool                 $is_new    True when creating a new variation.
	 * @return void
	 */
	private function render_editor( array $variation, bool $is_new ): void {
		$active_id = NPC_Repository::get_active_variation_id();
		$vid       = (string) $variation['id'];
		$is_active = ( ! $is_new && $vid === $active_id );
		$back_url  = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$layouts   = NPC_Defaults::get_layouts();
		$fonts     = NPC_Defaults::get_fonts();
		$weights   = NPC_Defaults::get_font_weights();
		$presets   = NPC_Defaults::get_color_presets();
		$typo      = $variation['typography'];
		$light     = $variation['colors']['light'];
		$dark      = $variation['colors']['dark'];
		$plans     = is_array( $variation['plans'] ?? null ) ? $variation['plans'] : array();
		$sc_id     = '[negin_pricing_cards id="' . $vid . '"]';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="npc-editor-form" class="npc-editor-form">
			<input type="hidden" name="action" value="npc_save_variation">
			<input type="hidden" name="npc_variation[_is_new]" value="<?php echo $is_new ? '1' : '0'; ?>">
			<?php wp_nonce_field( 'npc_save_variation_nonce' ); ?>

			<div class="npc-editor-topbar">
				<div class="npc-topbar-right">
					<a href="<?php echo esc_url( $back_url ); ?>" class="button">→ بازگشت به لیست طرح‌ها</a>
					<input type="text" name="npc_variation[name]" id="npc-var-name" class="npc-title-input" value="<?php echo esc_attr( (string) $variation['name'] ); ?>" placeholder="نام طرح" required>
					<?php if ( $is_active ) : ?>
						<span class="npc-active-badge">✓ طرح فعال اصلی</span>
					<?php endif; ?>
				</div>
				<div class="npc-topbar-left">
					<?php if ( ! $is_active ) : ?>
						<label class="npc-activate-check">
							<input type="checkbox" name="npc_make_active" value="1">
							فعال‌سازی به عنوان طرح اصلی پس از ذخیره
						</label>
					<?php endif; ?>
					<button type="submit" class="button button-primary button-large">ذخیره تغییرات</button>
				</div>
			</div>

			<div class="npc-editor-grid">
				<!-- Top: Controls -->
				<div class="npc-controls-pane">
					<nav class="npc-tabs" role="tablist">
						<button type="button" class="npc-tab is-active" data-tab="plans">کارت‌ها و ویژگی‌ها</button>
						<button type="button" class="npc-tab" data-tab="colors">رنگ‌بندی و حالت تاریک</button>
						<button type="button" class="npc-tab" data-tab="typography">تایپوگرافی و چیدمان</button>
						<button type="button" class="npc-tab" data-tab="header">سربرگ و شورت‌کد</button>
					</nav>

					<!-- TAB 1: Plans & nested Features -->
					<section class="npc-tab-panel is-active" data-panel="plans">
						<div class="npc-panel-head">
							<h2>کارت‌های تعرفه</h2>
							<button type="button" class="button button-secondary" id="npc-add-plan">+ افزودن کارت جدید</button>
						</div>

						<div id="npc-plans-list" class="npc-plans-list">
							<?php
							foreach ( $plans as $p_idx => $plan ) {
								$this->render_plan_item( $p_idx, $plan, 0 === $p_idx );
							}
							?>
						</div>

						<template id="npc-plan-template">
							<?php $this->render_plan_item( '__P__', NPC_Defaults::get_blank_plan(), true ); ?>
						</template>
					</section>

					<!-- TAB 2: Colors & Dark Mode -->
					<section class="npc-tab-panel" data-panel="colors">
						<div class="npc-panel-head">
							<h2>پالت رنگ‌بندی</h2>
							<span class="npc-hint">تغییرات بلافاصله در پیش‌نمایش پایین اعمال می‌شوند</span>
						</div>

						<div class="npc-presets-row">
							<span class="npc-preset-label">پیش‌تنظیم‌های آماده:</span>
							<?php foreach ( $presets as $p_key => $preset ) : ?>
								<button type="button" class="button npc-preset-btn" data-preset="<?php echo esc_attr( $p_key ); ?>">
									<?php echo esc_html( (string) $preset['label'] ); ?>
								</button>
							<?php endforeach; ?>
						</div>

						<div class="npc-field npc-mb-16">
							<label for="npc-theme-mode">رفتار حالت تاریک در سایت</label>
							<select id="npc-theme-mode" name="npc_variation[theme_mode]" data-live="theme_mode">
								<option value="auto" <?php selected( $variation['theme_mode'], 'auto' ); ?>>خودکار (هماهنگ با حالت تاریک قالب Woodmart Child)</option>
								<option value="light" <?php selected( $variation['theme_mode'], 'light' ); ?>>همیشه روشن</option>
								<option value="dark" <?php selected( $variation['theme_mode'], 'dark' ); ?>>همیشه تاریک</option>
							</select>
						</div>

						<?php
						$color_groups = array(
							'light' => 'رنگ‌های حالت روشن (Light Mode)',
							'dark'  => 'رنگ‌های حالت تاریک (Dark Mode — Option A Deep Slate)',
						);
						$color_labels = array(
							'card_bg'        => 'پس‌زمینه کارت',
							'card_border'    => 'حاشیه کارت',
							'inner_bg'       => 'پس‌زمینه کادر داخلی',
							'inner_border'   => 'حاشیه کادر داخلی',
							'inner_glow'     => 'رنگ هاله (Glow) کادر',
							'title_color'    => 'رنگ عنوان طرح',
							'price_color'    => 'رنگ قیمت',
							'muted_color'    => 'رنگ واحد / متن کم‌رنگ',
							'text_color'     => 'رنگ متن ویژگی فعال',
							'off_text_color' => 'رنگ متن ویژگی غیرفعال',
							'check_bg'       => 'پس‌زمینه دایره تیک',
							'check_fg'       => 'رنگ آیکون تیک',
							'cross_bg'       => 'پس‌زمینه دایره ضربدر',
							'cross_fg'       => 'رنگ آیکون ضربدر',
							'ribbon_bg'      => 'پس‌زمینه روبان تخفیف',
							'ribbon_fold'    => 'رنگ تاخوردگی روبان',
							'ribbon_text'    => 'رنگ متن روبان',
							'btn_bg'         => 'پس‌زمینه دکمه',
							'btn_hover_bg'   => 'پس‌زمینه دکمه (هاور)',
							'btn_text'       => 'رنگ متن دکمه',
						);
						foreach ( $color_groups as $mode => $heading ) :
							$palette = 'light' === $mode ? $light : $dark;
							?>
							<div class="npc-color-section">
								<h3><?php echo esc_html( $heading ); ?></h3>
								<div class="npc-colors-grid">
									<?php foreach ( $color_labels as $token => $label ) : ?>
										<?php $val = (string) ( $palette[ $token ] ?? '#000000' ); ?>
										<label class="npc-color-field">
											<span><?php echo esc_html( $label ); ?></span>
											<div class="npc-color-control">
												<input type="color" name="npc_variation[colors][<?php echo esc_attr( $mode ); ?>][<?php echo esc_attr( $token ); ?>]" value="<?php echo esc_attr( $val ); ?>" data-color-mode="<?php echo esc_attr( $mode ); ?>" data-color-token="<?php echo esc_attr( $token ); ?>">
												<code><?php echo esc_html( $val ); ?></code>
											</div>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</section>

					<!-- TAB 3: Typography & Layout -->
					<section class="npc-tab-panel" data-panel="typography">
						<div class="npc-panel-head">
							<h2>ساختار کارت</h2>
						</div>

						<div class="npc-layout-picker">
							<?php foreach ( $layouts as $l_key => $l_info ) : ?>
								<label class="npc-layout-option<?php echo $variation['layout'] === $l_key ? ' is-selected' : ''; ?>">
									<input type="radio" name="npc_variation[layout]" value="<?php echo esc_attr( $l_key ); ?>" <?php checked( $variation['layout'], $l_key ); ?> data-live="layout">
									<div class="npc-layout-thumb npc-thumb-<?php echo esc_attr( $l_key ); ?>" aria-hidden="true">
										<span class="t-line"></span>
										<span class="t-box"></span>
										<span class="t-rows"></span>
										<span class="t-btn"></span>
									</div>
									<strong><?php echo esc_html( $l_info['label'] ); ?></strong>
									<?php if ( '' !== trim( (string) ( $l_info['description'] ?? '' ) ) ) : ?>
										<small><?php echo esc_html( $l_info['description'] ); ?></small>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						</div>

						<div class="npc-grid-2 npc-mt-16">
							<div class="npc-field">
								<label>تعداد ستون در دسکتاپ</label>
								<select name="npc_variation[columns]" data-live="columns">
									<?php foreach ( array( 1, 2, 3, 4 ) as $c ) : ?>
										<option value="<?php echo esc_attr( (string) $c ); ?>" <?php selected( (int) $variation['columns'], $c ); ?>>
											<?php echo esc_html( $c . ' ستون' ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="npc-field">
								<label>موقعیت روبان تخفیف</label>
								<select name="npc_variation[typography][ribbon_position]" data-live="ribbon_position">
									<option value="right" <?php selected( $typo['ribbon_position'], 'right' ); ?>>راست</option>
									<option value="left" <?php selected( $typo['ribbon_position'], 'left' ); ?>>چپ</option>
								</select>
							</div>
						</div>

						<div class="npc-panel-head npc-mt-24">
							<h2>تایپوگرافی، فونت‌ها و وزن (ضخامت)</h2>
						</div>
						<div class="npc-typo-cards">
							<div class="npc-typo-card">
								<h3 class="npc-typo-card-title">عنوان کارت (طرح یاقوت / زمرد / الماسی)</h3>
								<div class="npc-field">
									<label>فونت عنوان</label>
									<select name="npc_variation[typography][title_font]" data-live-typo="title_font">
										<?php foreach ( $fonts as $fk => $fi ) : ?>
											<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $typo['title_font'], $fk ); ?>>
												<?php echo esc_html( $fi['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="npc-field">
									<label>وزن (ضخامت) عنوان</label>
									<select name="npc_variation[typography][title_weight]" data-live-typo="title_weight">
										<?php foreach ( $weights as $wk => $wl ) : ?>
											<option value="<?php echo esc_attr( $wk ); ?>" <?php selected( (int) $typo['title_weight'], (int) $wk ); ?>>
												<?php echo esc_html( $wl ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="npc-typo-card">
								<h3 class="npc-typo-card-title">قیمت و واحد (۹۹۰,۰۰۰ / تومان)</h3>
								<div class="npc-field">
									<label>فونت قیمت و واحد</label>
									<select name="npc_variation[typography][price_font]" data-live-typo="price_font">
										<?php foreach ( $fonts as $fk => $fi ) : ?>
											<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $typo['price_font'], $fk ); ?>>
												<?php echo esc_html( $fi['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="npc-grid-2">
									<div class="npc-field">
										<label>وزن عدد قیمت</label>
										<select name="npc_variation[typography][price_weight]" data-live-typo="price_weight">
											<?php foreach ( $weights as $wk => $wl ) : ?>
												<option value="<?php echo esc_attr( $wk ); ?>" <?php selected( (int) $typo['price_weight'], (int) $wk ); ?>>
													<?php echo esc_html( $wl ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="npc-field">
										<label>وزن واحد (/ تومان)</label>
										<select name="npc_variation[typography][unit_weight]" data-live-typo="unit_weight">
											<?php foreach ( $weights as $wk => $wl ) : ?>
												<option value="<?php echo esc_attr( $wk ); ?>" <?php selected( (int) $typo['unit_weight'], (int) $wk ); ?>>
													<?php echo esc_html( $wl ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>
							</div>

							<div class="npc-typo-card">
								<h3 class="npc-typo-card-title">ویژگی‌ها و توضیحات</h3>
								<div class="npc-field">
									<label>فونت ویژگی‌ها و توضیحات</label>
									<select name="npc_variation[typography][body_font]" data-live-typo="body_font">
										<?php foreach ( $fonts as $fk => $fi ) : ?>
											<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $typo['body_font'], $fk ); ?>>
												<?php echo esc_html( $fi['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="npc-field">
									<label>وزن (ضخامت) ویژگی‌ها</label>
									<select name="npc_variation[typography][body_weight]" data-live-typo="body_weight">
										<?php foreach ( $weights as $wk => $wl ) : ?>
											<option value="<?php echo esc_attr( $wk ); ?>" <?php selected( (int) $typo['body_weight'], (int) $wk ); ?>>
												<?php echo esc_html( $wl ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="npc-typo-card">
								<h3 class="npc-typo-card-title">دکمه خرید و روبان تخفیف</h3>
								<div class="npc-field">
									<label>فونت دکمه و روبان</label>
									<select name="npc_variation[typography][button_font]" data-live-typo="button_font">
										<?php foreach ( $fonts as $fk => $fi ) : ?>
											<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $typo['button_font'], $fk ); ?>>
												<?php echo esc_html( $fi['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="npc-field">
									<label>وزن (ضخامت) دکمه و روبان</label>
									<select name="npc_variation[typography][button_weight]" data-live-typo="button_weight">
										<?php foreach ( $weights as $wk => $wl ) : ?>
											<option value="<?php echo esc_attr( $wk ); ?>" <?php selected( (int) $typo['button_weight'], (int) $wk ); ?>>
												<?php echo esc_html( $wl ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>
						<p class="npc-typo-note">راهنما: ایران‌سنس وزن‌های ۲۰۰ تا ۹۰۰ (به‌جز ۶۰۰/۸۰۰)، یکان بخ تمام وزن‌های ۱۰۰ تا ۹۰۰ و لاله‌زار تنها وزن ۴۰۰ (Regular) را دارد.</p>

						<div class="npc-ranges-grid npc-mt-16">
							<?php
							$ranges = array(
								'title_size'   => array( 'اندازه عنوان', 14, 32, 'px' ),
								'price_size'   => array( 'اندازه قیمت', 22, 56, 'px' ),
								'body_size'    => array( 'اندازه ویژگی‌ها', 12, 20, 'px' ),
								'button_size'  => array( 'اندازه متن دکمه', 12, 22, 'px' ),
								'ribbon_size'  => array( 'اندازه روبان / بج تخفیف', 11, 24, 'px' ),
								'icon_size'    => array( 'اندازه آیکون جواهر', 48, 160, 'px' ),
								'card_radius'  => array( 'گردی گوشه کارت', 0, 40, 'px' ),
								'inner_radius' => array( 'گردی کادر داخلی', 0, 32, 'px' ),
								'border_width' => array( 'ضخامت حاشیه کارت', 0, 6, 'px' ),
								'glow_opacity' => array( 'شدت هاله کادر داخلی', 0, 100, '%' ),
							);
							foreach ( $ranges as $r_key => $meta ) :
								list( $r_label, $min, $max, $unit ) = $meta;
								$val = (int) ( $typo[ $r_key ] ?? $min );
								?>
								<label class="npc-range-field">
									<div class="npc-range-top">
										<span><?php echo esc_html( $r_label ); ?></span>
										<strong data-range-out="<?php echo esc_attr( $r_key ); ?>"><?php echo esc_html( $val . $unit ); ?></strong>
									</div>
									<input type="range" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" value="<?php echo esc_attr( (string) $val ); ?>" name="npc_variation[typography][<?php echo esc_attr( $r_key ); ?>]" data-live-range="<?php echo esc_attr( $r_key ); ?>" data-unit="<?php echo esc_attr( $unit ); ?>">
								</label>
							<?php endforeach; ?>
						</div>
					</section>

					<!-- TAB 4: Header & Shortcode -->
					<section class="npc-tab-panel" data-panel="header">
						<div class="npc-panel-head">
							<h2>سربرگ بخش و شناسه طرح</h2>
						</div>

						<div class="npc-grid-2">
							<div class="npc-field">
								<label for="npc-var-id">شناسه یکتا (Slug انگلیسی)</label>
								<input id="npc-var-id" type="text" dir="ltr" name="npc_variation[id]" value="<?php echo esc_attr( $vid ); ?>" <?php echo $is_new ? '' : 'readonly'; ?>>
								<small class="npc-field-help">در شورت‌کد <code>id="..."</code> استفاده می‌شود.</small>
							</div>
							<div class="npc-field">
								<label for="npc-eyebrow">برچسب بالای عنوان</label>
								<input id="npc-eyebrow" type="text" name="npc_variation[section_eyebrow]" value="<?php echo esc_attr( (string) $variation['section_eyebrow'] ); ?>" data-live="section_eyebrow">
							</div>
							<div class="npc-field npc-col-span-2">
								<label for="npc-sec-title">عنوان اصلی بخش</label>
								<input id="npc-sec-title" type="text" name="npc_variation[section_title]" value="<?php echo esc_attr( (string) $variation['section_title'] ); ?>" data-live="section_title">
							</div>
							<div class="npc-field npc-col-span-2">
								<label for="npc-sec-sub">زیرعنوان بخش</label>
								<textarea id="npc-sec-sub" rows="2" name="npc_variation[section_subtitle]" data-live="section_subtitle"><?php echo esc_textarea( (string) $variation['section_subtitle'] ); ?></textarea>
							</div>
							<div class="npc-field npc-col-span-2">
								<label for="npc-footer-note">یادداشت پایین کارت‌ها</label>
								<textarea id="npc-footer-note" rows="2" name="npc_variation[footer_note]" data-live="footer_note"><?php echo esc_textarea( (string) $variation['footer_note'] ); ?></textarea>
							</div>
							<div class="npc-field npc-checks npc-col-span-2">
								<label>
									<input type="checkbox" name="npc_variation[show_header]" value="1" <?php checked( ! empty( $variation['show_header'] ) ); ?> data-live="show_header">
									نمایش سربرگ بالای کارت‌ها
								</label>
								<label>
									<input type="checkbox" name="npc_variation[show_footer_note]" value="1" <?php checked( ! empty( $variation['show_footer_note'] ) ); ?> data-live="show_footer_note">
									نمایش یادداشت پایین کارت‌ها
								</label>
							</div>
						</div>

						<div class="npc-sc-help-box npc-mt-24">
							<h3>نمونه شورت‌کدهای این طرح</h3>
							<div class="npc-var-sc-row">
								<code>[negin_pricing_cards]</code>
								<button type="button" class="button button-small npc-copy-btn" data-copy-text="[negin_pricing_cards]">کپی</button>
							</div>
							<div class="npc-var-sc-row">
								<code><?php echo esc_html( $sc_id ); ?></code>
								<button type="button" class="button button-small npc-copy-btn" data-copy-text="<?php echo esc_attr( $sc_id ); ?>">کپی</button>
							</div>
							<p class="npc-hint">پارامترهای اختیاری: <code>columns="2"</code>، <code>layout="boxed_description"</code>، <code>theme="dark"</code>، <code>plans="ruby,emerald"</code></p>
						</div>
					</section>
				</div>

				<!-- Bottom: Full-width Live Preview -->
				<aside class="npc-preview-pane">
					<div class="npc-preview-card">
						<div class="npc-preview-toolbar">
							<strong>پیش‌نمایش زنده</strong>
							<div class="npc-preview-toggles">
								<button type="button" class="button button-small is-active" data-preview-theme="light">روشن</button>
								<button type="button" class="button button-small" data-preview-theme="dark">تاریک</button>
								<span class="npc-strip-sep">|</span>
								<button type="button" class="button button-small is-active" data-preview-device="desktop">دسکتاپ</button>
								<button type="button" class="button button-small" data-preview-device="mobile">موبایل</button>
							</div>
						</div>
						<div class="npc-preview-stage is-light is-desktop" id="npc-preview-stage">
							<div id="npc-live-preview">
								<?php
								$preview_var = $variation;
								echo '<style id="npc-live-preview-style">' . NPC_Shortcode::build_variation_css( $preview_var ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated from sanitized hex/int values.
								echo NPC_Shortcode::render_variation_markup( $preview_var, array( 'theme_mode' => 'light' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fully escaped inside renderer.
								?>
							</div>
						</div>
					</div>
				</aside>
			</div>
		</form>
		<?php
	}

	/**
	 * Render one repeatable plan accordion item with its nested feature repeater.
	 *
	 * @since  0.1.0-beta.1
	 * @param  int|string           $p_idx    Zero-based plan index or `__P__` template placeholder.
	 * @param  array<string, mixed> $plan     Plan data array.
	 * @param  bool                 $expanded Whether the accordion starts expanded.
	 * @return void
	 */
	private function render_plan_item( int|string $p_idx, array $plan, bool $expanded = false ): void {
		$prefix   = 'npc_variation[plans][' . $p_idx . ']';
		$gems     = NPC_Defaults::get_gem_icons();
		$features = is_array( $plan['features'] ?? null ) ? $plan['features'] : array();
		$title    = (string) ( $plan['title'] ?? '' );
		$price    = (string) ( $plan['price'] ?? '' );
		$ribbon   = ! empty( $plan['ribbon_enabled'] );
		?>
		<div class="npc-plan-item<?php echo $expanded ? ' is-open' : ''; ?>" data-plan-item>
			<div class="npc-plan-head">
				<button type="button" class="npc-plan-toggle" data-plan-action="toggle" aria-expanded="<?php echo $expanded ? 'true' : 'false'; ?>">
					<span class="npc-chevron" aria-hidden="true"></span>
					<strong data-plan-summary-title><?php echo esc_html( '' !== $title ? $title : 'طرح بدون نام' ); ?></strong>
					<span class="npc-plan-summary-price" data-plan-summary-price><?php echo esc_html( $price ); ?></span>
					<?php if ( $ribbon ) : ?>
						<span class="npc-pill">روبان</span>
					<?php endif; ?>
				</button>
				<div class="npc-plan-btns">
					<button type="button" class="button button-small" data-plan-action="up" title="بالا">↑</button>
					<button type="button" class="button button-small" data-plan-action="down" title="پایین">↓</button>
					<button type="button" class="button button-small" data-plan-action="duplicate" title="کپی">کپی</button>
					<button type="button" class="button button-small npc-btn-danger" data-plan-action="remove" title="حذف">حذف</button>
				</div>
			</div>

			<div class="npc-plan-body">
				<div class="npc-grid-3">
					<div class="npc-field">
						<label>عنوان کارت *</label>
						<input type="text" data-field="title" name="<?php echo esc_attr( $prefix . '[title]' ); ?>" value="<?php echo esc_attr( $title ); ?>" required>
					</div>
					<div class="npc-field">
						<label>شناسه کارت (اختیاری)</label>
						<input type="text" dir="ltr" data-field="id" name="<?php echo esc_attr( $prefix . '[id]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['id'] ?? '' ) ); ?>" placeholder="ruby">
					</div>
					<div class="npc-field">
						<label>آیکون سه‌بعدی</label>
						<select data-field="icon_type" name="<?php echo esc_attr( $prefix . '[icon_type]' ); ?>">
							<?php foreach ( $gems as $g_key => $g_info ) : ?>
								<option value="<?php echo esc_attr( $g_key ); ?>" <?php selected( (string) ( $plan['icon_type'] ?? 'ruby' ), $g_key ); ?>>
									<?php echo esc_html( $g_info['label'] ); ?>
								</option>
							<?php endforeach; ?>
							<option value="custom" <?php selected( (string) ( $plan['icon_type'] ?? 'ruby' ), 'custom' ); ?>>تصویر دلخواه (آپلود)</option>
							<option value="none" <?php selected( (string) ( $plan['icon_type'] ?? 'ruby' ), 'none' ); ?>>بدون آیکون</option>
						</select>
					</div>

					<div class="npc-field npc-col-span-3 npc-custom-icon-row" data-custom-icon-row style="<?php echo 'custom' === (string) ( $plan['icon_type'] ?? '' ) ? '' : 'display:none;'; ?>">
						<label>آدرس تصویر دلخواه</label>
						<div class="npc-media-row">
							<input type="text" dir="ltr" data-field="icon_custom" name="<?php echo esc_attr( $prefix . '[icon_custom]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['icon_custom'] ?? '' ) ); ?>" placeholder="https://...">
							<button type="button" class="button npc-media-btn">انتخاب از رسانه</button>
						</div>
					</div>

					<div class="npc-field">
						<label>قیمت</label>
						<input type="text" data-field="price" name="<?php echo esc_attr( $prefix . '[price]' ); ?>" value="<?php echo esc_attr( $price ); ?>" placeholder="999">
					</div>
					<div class="npc-field">
						<label>واحد قیمت</label>
						<input type="text" data-field="unit" name="<?php echo esc_attr( $prefix . '[unit]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['unit'] ?? '/ تومان' ) ); ?>">
					</div>
					<div class="npc-field">
						<label>قیمت قبلی (خط‌خورده)</label>
						<input type="text" data-field="old_price" name="<?php echo esc_attr( $prefix . '[old_price]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['old_price'] ?? '' ) ); ?>" placeholder="اختیاری">
					</div>

					<div class="npc-field npc-col-span-3">
						<label>توضیحات کوتاه (نمایش در چیدمان کادر توضیحات / یکپارچه)</label>
						<textarea rows="2" data-field="description" name="<?php echo esc_attr( $prefix . '[description]' ); ?>"><?php echo esc_textarea( (string) ( $plan['description'] ?? '' ) ); ?></textarea>
					</div>

					<div class="npc-field">
						<label>متن روبان گوشه</label>
						<input type="text" data-field="ribbon_text" name="<?php echo esc_attr( $prefix . '[ribbon_text]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['ribbon_text'] ?? '' ) ); ?>" placeholder="تخفیف ویژه %">
					</div>
					<div class="npc-field">
						<label>رنگ حاشیه اختصاصی (اختیاری)</label>
						<div class="npc-media-row">
							<input type="text" dir="ltr" data-field="accent_color" name="<?php echo esc_attr( $prefix . '[accent_color]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['accent_color'] ?? '' ) ); ?>" placeholder="خالی = پیش‌فرض">
						</div>
					</div>
					<div class="npc-field npc-checks npc-align-end">
						<label>
							<input type="checkbox" data-field="ribbon_enabled" name="<?php echo esc_attr( $prefix . '[ribbon_enabled]' ); ?>" value="1" <?php checked( $ribbon ); ?>>
							نمایش روبان
						</label>
						<label>
							<input type="checkbox" data-field="is_featured" name="<?php echo esc_attr( $prefix . '[is_featured]' ); ?>" value="1" <?php checked( ! empty( $plan['is_featured'] ) ); ?>>
							برجسته
						</label>
					</div>

					<div class="npc-field">
						<label>متن دکمه</label>
						<input type="text" data-field="button_text" name="<?php echo esc_attr( $prefix . '[button_text]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['button_text'] ?? 'خرید و تحویل آنی' ) ); ?>">
					</div>
					<div class="npc-field npc-col-span-2">
						<label>لینک دکمه</label>
						<div class="npc-media-row">
							<input type="text" dir="ltr" data-field="button_url" name="<?php echo esc_attr( $prefix . '[button_url]' ); ?>" value="<?php echo esc_attr( (string) ( $plan['button_url'] ?? '#' ) ); ?>" placeholder="https://3300.ir/...">
							<label class="npc-inline-check">
								<input type="checkbox" data-field="open_new_tab" name="<?php echo esc_attr( $prefix . '[open_new_tab]' ); ?>" value="1" <?php checked( ! empty( $plan['open_new_tab'] ) ); ?>>
								تب جدید
							</label>
						</div>
					</div>
				</div>

				<!-- Nested Features Repeater -->
				<div class="npc-features-editor">
					<div class="npc-features-head">
						<strong>لیست ویژگی‌های این کارت</strong>
						<button type="button" class="button button-small" data-feat-add>+ افزودن ویژگی</button>
					</div>
					<div class="npc-features-list" data-features-list>
						<?php
						foreach ( $features as $f_idx => $feat ) {
							$this->render_feature_row( $p_idx, $f_idx, $feat );
						}
						?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render one feature row inside a plan card's nested repeater.
	 *
	 * @since  0.1.0-beta.1
	 * @param  int|string           $p_idx Plan index or template placeholder.
	 * @param  int|string           $f_idx Feature index or template placeholder.
	 * @param  array<string, mixed> $feat  Feature record containing `text` and `included`.
	 * @return void
	 */
	private function render_feature_row( int|string $p_idx, int|string $f_idx, array $feat ): void {
		$name_base = 'npc_variation[plans][' . $p_idx . '][features][' . $f_idx . ']';
		$is_on     = ! empty( $feat['included'] );
		?>
		<div class="npc-feat-row<?php echo $is_on ? ' is-on' : ' is-off'; ?>" data-feat-row>
			<button type="button" class="npc-feat-toggle" data-feat-action="toggle" title="تغییر وضعیت دارد / ندارد">
				<?php echo $is_on ? '✓' : '×'; ?>
			</button>
			<input type="hidden" data-feat-included name="<?php echo esc_attr( $name_base . '[included]' ); ?>" value="<?php echo $is_on ? '1' : '0'; ?>">
			<input type="text" data-feat-text name="<?php echo esc_attr( $name_base . '[text]' ); ?>" value="<?php echo esc_attr( (string) ( $feat['text'] ?? '' ) ); ?>" placeholder="متن ویژگی...">
			<button type="button" class="button button-small" data-feat-action="up" title="بالا">↑</button>
			<button type="button" class="button button-small" data-feat-action="down" title="پایین">↓</button>
			<button type="button" class="button button-small npc-btn-danger" data-feat-action="remove" title="حذف">×</button>
		</div>
		<?php
	}
}
