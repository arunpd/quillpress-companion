<?php
/**
 * Plugin Name: QuillBridge Companion
 * Plugin URI: https://github.com/arunpd/quillpress-companion
 * Description: Adds "Edit in QuillPress" and "New Story in QuillPress" shortcuts to WordPress Admin plus 1-click sign-in support for the native QuillPress macOS writing studio.
 * Version: 1.0.1
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * Author: Arun Prabhudesai
 * Author URI: https://wpoid.com/quillpress-pro/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: quillbridge-companion
 *
 * @package QuillBridge_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'QUILLBRIDGE_COMPANION_VERSION', '1.0.1' );
define( 'QUILLBRIDGE_COMPANION_APP_ID', '7c4e9b2a-3f81-4d90-a52e-91b7c3e4f201' );
define( 'QUILLBRIDGE_COMPANION_OPTION', 'quillbridge_companion_options' );

/**
 * Main plugin class for QuillBridge Companion.
 */
final class QuillBridge_Companion {

	/**
	 * Singleton instance.
	 *
	 * @var QuillBridge_Companion|null
	 */
	private static $instance = null;

	/**
	 * Returns the singleton instance.
	 *
	 * @return QuillBridge_Companion
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks into WordPress actions and filters.
	 */
	private function __construct() {
		add_action( 'admin_bar_menu', array( $this, 'register_admin_bar_items' ), 90 );
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'register_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_link' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	/**
	 * Default plugin options.
	 *
	 * @return array<string, int>
	 */
	public function default_options() {
		return array(
			'show_admin_bar'      => 1,
			'show_row_actions'    => 1,
			'enable_direct_login' => 1,
		);
	}

	/**
	 * Retrieves normalized plugin options.
	 *
	 * @return array<string, int>
	 */
	public function get_options() {
		$saved = get_option( QUILLBRIDGE_COMPANION_OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, $this->default_options() );
	}

	/**
	 * Sanitizes plugin settings before saving.
	 *
	 * @param mixed $input Raw form input.
	 * @return array<string, int>
	 */
	public function sanitize_options( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		return array(
			'show_admin_bar'      => ! empty( $input['show_admin_bar'] ) ? 1 : 0,
			'show_row_actions'    => ! empty( $input['show_row_actions'] ) ? 1 : 0,
			'enable_direct_login' => ! empty( $input['enable_direct_login'] ) ? 1 : 0,
		);
	}

	/**
	 * Builds a quillpress:// deep link for opening or drafting a post.
	 *
	 * @param string $action  Action segment ('open' or 'new').
	 * @param int    $post_id Optional post ID when action is 'open'.
	 * @return string
	 */
	public function build_deep_link( $action, $post_id = 0 ) {
		$site_param = rawurlencode( home_url( '/' ) );
		$post_id    = absint( $post_id );

		if ( 'open' === $action && $post_id > 0 ) {
			return sprintf( 'quillpress://open?site=%s&post_id=%d', $site_param, $post_id );
		}

		return sprintf( 'quillpress://new?site=%s', $site_param );
	}

	/**
	 * Builds the WordPress 5.6+ 1-click browser Application Password authorization URL.
	 *
	 * @return string
	 */
	public function build_browser_auth_url() {
		return add_query_arg(
			array(
				'app_name'    => 'QuillPress',
				'app_id'      => QUILLBRIDGE_COMPANION_APP_ID,
				'success_url' => 'quillpress://wp-callback',
			),
			admin_url( 'authorize-application.php' )
		);
	}

	/**
	 * Adds QuillPress shortcuts to the WordPress Admin bar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar WordPress Admin Bar instance.
	 */
	public function register_admin_bar_items( $wp_admin_bar ) {
		$options = $this->get_options();
		if ( empty( $options['show_admin_bar'] ) ) {
			return;
		}
		if ( ! is_user_logged_in() || ! current_user_can( 'edit_posts' ) || ! is_admin_bar_showing() ) {
			return;
		}

		$post_id = 0;
		if ( ! is_admin() && is_singular() ) {
			$post_id = absint( get_queried_object_id() );
		} elseif ( is_admin() && function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID inspection for Admin bar shortcut.
			if ( $screen && 'post' === $screen->base && isset( $_GET['post'] ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only post ID inspection for Admin bar shortcut.
				$post_id = absint( wp_unslash( $_GET['post'] ) );
			}
		}

		if ( $post_id > 0 && current_user_can( 'edit_post', $post_id ) ) {
			$primary_title = esc_html__( 'Edit in QuillPress', 'quillbridge-companion' );
			$primary_href  = esc_url( $this->build_deep_link( 'open', $post_id ), array( 'quillpress', 'https', 'http' ) );
		} else {
			$primary_title = esc_html__( 'New Story in QuillPress', 'quillbridge-companion' );
			$primary_href  = esc_url( $this->build_deep_link( 'new' ), array( 'quillpress', 'https', 'http' ) );
		}

		$wp_admin_bar->add_node(
			array(
				'id'    => 'quillbridge-companion',
				'title' => $primary_title,
				'href'  => $primary_href,
			)
		);

		$wp_admin_bar->add_node(
			array(
				'id'     => 'quillbridge-new',
				'parent' => 'quillbridge-companion',
				'title'  => esc_html__( 'New Story in QuillPress', 'quillbridge-companion' ),
				'href'   => esc_url( $this->build_deep_link( 'new' ), array( 'quillpress', 'https', 'http' ) ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'id'     => 'quillbridge-connect',
				'parent' => 'quillbridge-companion',
				'title'  => esc_html__( '1-Click Browser Connect', 'quillbridge-companion' ),
				'href'   => esc_url( $this->build_browser_auth_url() ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'id'     => 'quillbridge-settings',
				'parent' => 'quillbridge-companion',
				'title'  => esc_html__( 'QuillBridge Settings', 'quillbridge-companion' ),
				'href'   => esc_url( admin_url( 'options-general.php?page=quillbridge-companion' ) ),
			)
		);
	}

	/**
	 * Adds an "Edit in QuillPress" link to post and page list table row actions.
	 *
	 * @param array<string, string> $actions Existing row actions.
	 * @param WP_Post               $post    Current post object.
	 * @return array<string, string>
	 */
	public function add_row_action( $actions, $post ) {
		$options = $this->get_options();
		if ( empty( $options['show_row_actions'] ) ) {
			return $actions;
		}
		if ( ! ( $post instanceof WP_Post ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$href                          = esc_url( $this->build_deep_link( 'open', $post->ID ), array( 'quillpress', 'https', 'http' ) );
		$actions['quillbridge_edit'] = sprintf(
			'<a href="%s">%s</a>',
			$href,
			esc_html__( 'Edit in QuillPress', 'quillbridge-companion' )
		);

		return $actions;
	}

	/**
	 * Adds the Settings link on the Plugins list table.
	 *
	 * @param array<int, string> $links Existing plugin action links.
	 * @return array<int, string>
	 */
	public function add_plugin_action_link( $links ) {
		$settings_url  = esc_url( admin_url( 'options-general.php?page=quillbridge-companion' ) );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			$settings_url,
			esc_html__( 'Settings', 'quillbridge-companion' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Registers the Settings -> QuillBridge admin page.
	 */
	public function register_settings_page() {
		add_options_page(
			esc_html__( 'QuillBridge Companion', 'quillbridge-companion' ),
			esc_html__( 'QuillBridge', 'quillbridge-companion' ),
			'edit_posts',
			'quillbridge-companion',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registers plugin option group and sanitization callback.
	 */
	public function register_settings() {
		register_setting(
			'quillbridge_companion_group',
			QUILLBRIDGE_COMPANION_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => $this->default_options(),
			)
		);
	}

	/**
	 * Renders the Settings -> QuillBridge screen using native WordPress Admin UI.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$options           = $this->get_options();
		$is_https          = is_ssl();
		$app_passwords_ok  = function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available();
		$rest_endpoint_url = rest_url( 'wp/v2/' );
		$connect_url       = $this->build_browser_auth_url();
		$open_url          = $this->build_deep_link( 'new' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'QuillBridge Companion', 'quillbridge-companion' ); ?></h1>
			<p><?php echo esc_html__( 'Connect your WordPress site to the native QuillPress macOS writing studio with 1-click browser authorization and Admin bar shortcuts.', 'quillbridge-companion' ); ?></p>

			<h2><?php echo esc_html__( 'Connect This Site to QuillPress', 'quillbridge-companion' ); ?></h2>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $connect_url ); ?>">
					<?php echo esc_html__( 'Connect in 1 Click', 'quillbridge-companion' ); ?>
				</a>
				<a class="button button-secondary" href="<?php echo esc_url( $open_url, array( 'quillpress', 'https', 'http' ) ); ?>">
					<?php echo esc_html__( 'Open QuillPress', 'quillbridge-companion' ); ?>
				</a>
			</p>

			<table class="widefat striped" style="max-width: 720px; margin-top: 16px;">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Connection Check', 'quillbridge-companion' ); ?></th>
						<th><?php echo esc_html__( 'Status', 'quillbridge-companion' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td><strong><?php echo esc_html__( 'HTTPS Enabled', 'quillbridge-companion' ); ?></strong></td>
						<td><?php echo $is_https ? esc_html__( 'Ready (HTTPS active)', 'quillbridge-companion' ) : esc_html__( 'Warning: HTTPS is required for production REST Application Passwords', 'quillbridge-companion' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php echo esc_html__( 'WordPress REST API', 'quillbridge-companion' ); ?></strong></td>
						<td><code><?php echo esc_html( $rest_endpoint_url ); ?></code></td>
					</tr>
					<tr>
						<td><strong><?php echo esc_html__( 'Application Passwords', 'quillbridge-companion' ); ?></strong></td>
						<td><?php echo $app_passwords_ok ? esc_html__( 'Available', 'quillbridge-companion' ) : esc_html__( 'Disabled on this site (enable Application Passwords or HTTPS)', 'quillbridge-companion' ); ?></td>
					</tr>
					<tr>
						<td><strong><?php echo esc_html__( 'Free MIT macOS App', 'quillbridge-companion' ); ?></strong></td>
						<td>
							<a href="<?php echo esc_url( 'https://github.com/arunpd/quillpress' ); ?>" target="_blank" rel="noopener noreferrer">
								<?php echo esc_html__( 'Download QuillPress Core (MIT)', 'quillbridge-companion' ); ?>
							</a>
							<br />
							<code>brew install --cask arunpd/tap/quillpress</code>
						</td>
					</tr>
				</tbody>
			</table>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<hr style="margin: 24px 0;" />
				<h2><?php echo esc_html__( 'Companion Settings', 'quillbridge-companion' ); ?></h2>
				<form method="post" action="options.php">
					<?php settings_fields( 'quillbridge_companion_group' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Admin Bar Shortcuts', 'quillbridge-companion' ); ?></th>
							<td>
								<label for="quillbridge_show_admin_bar">
									<input type="checkbox" id="quillbridge_show_admin_bar" name="<?php echo esc_attr( QUILLBRIDGE_COMPANION_OPTION ); ?>[show_admin_bar]" value="1" <?php checked( 1, (int) $options['show_admin_bar'] ); ?> />
									<?php echo esc_html__( 'Show "Edit in QuillPress" and "New Story in QuillPress" in the WordPress Admin Bar', 'quillbridge-companion' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Post & Page Row Actions', 'quillbridge-companion' ); ?></th>
							<td>
								<label for="quillbridge_show_row_actions">
									<input type="checkbox" id="quillbridge_show_row_actions" name="<?php echo esc_attr( QUILLBRIDGE_COMPANION_OPTION ); ?>[show_row_actions]" value="1" <?php checked( 1, (int) $options['show_row_actions'] ); ?> />
									<?php echo esc_html__( 'Show "Edit in QuillPress" hover link on Posts and Pages lists', 'quillbridge-companion' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Direct REST Sign-In', 'quillbridge-companion' ); ?></th>
							<td>
								<label for="quillbridge_enable_direct_login">
									<input type="checkbox" id="quillbridge_enable_direct_login" name="<?php echo esc_attr( QUILLBRIDGE_COMPANION_OPTION ); ?>[enable_direct_login]" value="1" <?php checked( 1, (int) $options['enable_direct_login'] ); ?> />
									<?php echo esc_html__( 'Allow HTTPS POST /wp-json/quillpress/v1/login to exchange valid credentials for a scoped Application Password', 'quillbridge-companion' ); ?>
								</label>
							</td>
						</tr>
					</table>
					<?php submit_button(); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Registers REST API endpoints under namespace quillpress/v1 for compatibility with QuillPress macOS clients.
	 */
	public function register_rest_routes() {
		register_rest_route(
			'quillpress/v1',
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'handle_status_request' ),
				'permission_callback' => '__return_true',
			)
		);

		// Intentionally public credential-exchange endpoint; handle_login_request() enforces HTTPS, rate limiting, wp_authenticate(), edit_posts, and create_app_password.
		register_rest_route(
			'quillpress/v1',
			'/login',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_login_request' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'username'    => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'password'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'device_name' => array(
						'type'              => 'string',
						'required'          => false,
						'default'           => 'QuillPress',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Handles GET /wp-json/quillpress/v1/status.
	 *
	 * @return WP_REST_Response
	 */
	public function handle_status_request() {
		$options = $this->get_options();
		return rest_ensure_response(
			array(
				'plugin'                  => 'quillbridge-companion',
				'version'                 => QUILLBRIDGE_COMPANION_VERSION,
				'app_passwords_available' => function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available(),
				'direct_login_enabled'    => ! empty( $options['enable_direct_login'] ),
				'is_ssl'                  => is_ssl(),
			)
		);
	}

	/**
	 * Extracts a sanitized client IP string for rate limiting.
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$raw_ip = '';
		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$raw_ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		return $raw_ip ? $raw_ip : 'unknown';
	}

	/**
	 * Handles POST /wp-json/quillpress/v1/login by minting a scoped Application Password.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_login_request( WP_REST_Request $request ) {
		$options = $this->get_options();
		if ( empty( $options['enable_direct_login'] ) ) {
			return new WP_Error(
				'quillbridge_login_disabled',
				__( 'Direct QuillPress login is disabled by the site administrator.', 'quillbridge-companion' ),
				array( 'status' => 403 )
			);
		}

		$is_local = function_exists( 'wp_get_environment_type' ) && 'local' === wp_get_environment_type();
		if ( ! is_ssl() && ! $is_local ) {
			return new WP_Error(
				'quillbridge_https_required',
				__( 'HTTPS is required for direct QuillPress authentication.', 'quillbridge-companion' ),
				array( 'status' => 403 )
			);
		}

		if ( ! function_exists( 'wp_is_application_passwords_available' )
			|| ! wp_is_application_passwords_available()
			|| ! class_exists( 'WP_Application_Passwords' )
		) {
			return new WP_Error(
				'quillbridge_app_passwords_unavailable',
				__( 'WordPress Application Passwords are not available on this site.', 'quillbridge-companion' ),
				array( 'status' => 501 )
			);
		}

		$username    = trim( (string) $request->get_param( 'username' ) );
		$password    = (string) $request->get_param( 'password' );
		$device_name = trim( (string) $request->get_param( 'device_name' ) );
		if ( '' === $device_name ) {
			$device_name = 'QuillPress';
		}

		$rate_key = 'quillbridge_rl_' . md5( $this->get_client_ip() . '|' . strtolower( $username ) );
		$failures = (int) get_transient( $rate_key );
		if ( $failures >= 5 ) {
			return new WP_Error(
				'quillbridge_rate_limited',
				__( 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.', 'quillbridge-companion' ),
				array( 'status' => 429 )
			);
		}

		$user = wp_authenticate( $username, $password );
		if ( is_wp_error( $user ) || ! ( $user instanceof WP_User ) ) {
			set_transient( $rate_key, $failures + 1, 15 * MINUTE_IN_SECONDS );
			return new WP_Error(
				'quillbridge_invalid_credentials',
				__( 'Invalid WordPress username or password.', 'quillbridge-companion' ),
				array( 'status' => 401 )
			);
		}

		if ( ! user_can( $user, 'edit_posts' )
			|| ! user_can( $user, 'create_app_password', $user->ID )
			|| ! wp_is_application_passwords_available_for_user( $user )
		) {
			return new WP_Error(
				'quillbridge_insufficient_permissions',
				__( 'Your account does not have permission to edit posts or create Application Passwords.', 'quillbridge-companion' ),
				array( 'status' => 403 )
			);
		}

		$created = WP_Application_Passwords::create_new_application_password(
			$user->ID,
			array(
				'name'   => substr( $device_name, 0, 80 ),
				'app_id' => QUILLBRIDGE_COMPANION_APP_ID,
			)
		);

		if ( is_wp_error( $created ) || ! is_array( $created ) || empty( $created[0] ) ) {
			return new WP_Error(
				'quillbridge_token_creation_failed',
				__( 'Could not create a WordPress Application Password for QuillPress.', 'quillbridge-companion' ),
				array( 'status' => 500 )
			);
		}

		delete_transient( $rate_key );

		return rest_ensure_response(
			array(
				'user_id'      => (int) $user->ID,
				'username'     => $user->user_login,
				'display_name' => $user->display_name,
				'roles'        => array_values( (array) $user->roles ),
				'app_password' => $created[0],
			)
		);
	}
}

QuillBridge_Companion::instance();
