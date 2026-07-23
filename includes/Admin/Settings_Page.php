<?php
/**
 * Admin settings page (Settings → Styble AI).
 *
 * @package ShapedPlugin\StybleAI\Admin
 */

namespace ShapedPlugin\StybleAI\Admin;

use ShapedPlugin\StybleAI\Providers;
use ShapedPlugin\StybleAI\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings_Page class.
 */
class Settings_Page {

	/**
	 * Init hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_post' ) );
	}

	/**
	 * Register settings submenu.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_options_page(
			__( 'Styble AI', 'styble-ai' ),
			__( 'Styble AI', 'styble-ai' ),
			'manage_options',
			'styble-ai',
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Save form.
	 *
	 * @return void
	 */
	public static function handle_post() {
		if ( ! isset( $_POST['styble_ai_settings_nonce'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		check_admin_referer( 'styble_ai_save_settings', 'styble_ai_settings_nonce' );

		$incoming = array(
			'enabled'  => ! empty( $_POST['enabled'] ),
			'mode'     => isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'mock',
			'provider' => isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : 'gemini',
			'model'    => isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '',
			'base_url' => isset( $_POST['base_url'] ) ? esc_url_raw( wp_unslash( $_POST['base_url'] ) ) : '',
		);
		if ( isset( $_POST['api_key'] ) ) {
			$incoming['api_key'] = sanitize_text_field( wp_unslash( $_POST['api_key'] ) );
		}

		Settings::sanitize_and_save( $incoming );
		add_settings_error( 'styble_ai', 'saved', __( 'Settings saved.', 'styble-ai' ), 'updated' );
	}

	/**
	 * Render page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s        = Settings::get_for_admin();
		$catalog  = Providers::catalog();
		$models   = Providers::models_for( $s['provider'] );
		if ( $s['model'] && ! in_array( $s['model'], $models, true ) ) {
			$models[] = $s['model'];
		}
		settings_errors( 'styble_ai' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Styble AI', 'styble-ai' ); ?></h1>
			<p><?php echo esc_html__( 'Bring your own API key (Gemini, Groq, OpenRouter, OpenAI). Use Mock mode for local testing without a key.', 'styble-ai' ); ?></p>
			<p class="description"><?php echo esc_html__( 'Content AI appears in the block toolbar and inspector for Advanced Text and Info Box.', 'styble-ai' ); ?></p>
			<form method="post">
				<?php wp_nonce_field( 'styble_ai_save_settings', 'styble_ai_settings_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Enabled', 'styble-ai' ); ?></th>
						<td><label><input type="checkbox" name="enabled" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?> /> <?php echo esc_html__( 'Enable Styble AI in the editor', 'styble-ai' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="styble-ai-mode"><?php echo esc_html__( 'Mode', 'styble-ai' ); ?></label></th>
						<td>
							<select name="mode" id="styble-ai-mode">
								<option value="mock" <?php selected( $s['mode'], 'mock' ); ?>><?php echo esc_html__( 'Mock (no API key)', 'styble-ai' ); ?></option>
								<option value="byok" <?php selected( $s['mode'], 'byok' ); ?>><?php echo esc_html__( 'BYOK (your API key)', 'styble-ai' ); ?></option>
								<option value="managed" <?php selected( $s['mode'], 'managed' ); ?>><?php echo esc_html__( 'Managed (coming soon)', 'styble-ai' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="styble-ai-provider"><?php echo esc_html__( 'Provider', 'styble-ai' ); ?></label></th>
						<td>
							<select name="provider" id="styble-ai-provider">
								<?php foreach ( $catalog as $row ) : ?>
									<option value="<?php echo esc_attr( $row['id'] ); ?>" <?php selected( $s['provider'], $row['id'] ); ?>><?php echo esc_html( $row['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Dev tip: Gemini or Groq free tiers. Multi-model: OpenRouter.', 'styble-ai' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="styble-ai-model"><?php echo esc_html__( 'Model', 'styble-ai' ); ?></label></th>
						<td>
							<select name="model" id="styble-ai-model">
								<?php foreach ( $models as $model ) : ?>
									<option value="<?php echo esc_attr( $model ); ?>" <?php selected( $s['model'], $model ); ?>><?php echo esc_html( $model ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="styble-ai-key"><?php echo esc_html__( 'API key', 'styble-ai' ); ?></label></th>
						<td>
							<input type="password" class="regular-text" name="api_key" id="styble-ai-key" value="" autocomplete="off" placeholder="<?php echo esc_attr( $s['api_key_preview'] ? $s['api_key_preview'] : __( 'Paste key…', 'styble-ai' ) ); ?>" />
							<p class="description"><?php echo esc_html__( 'Leave blank to keep the existing key. Keys are never shown in the editor status API.', 'styble-ai' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="styble-ai-base"><?php echo esc_html__( 'Base URL (optional)', 'styble-ai' ); ?></label></th>
						<td><input type="url" class="regular-text" name="base_url" id="styble-ai-base" value="<?php echo esc_attr( $s['base_url'] ); ?>" placeholder="https://…" /></td>
					</tr>
				</table>
				<?php submit_button( __( 'Save settings', 'styble-ai' ) ); ?>
			</form>
		</div>
		<?php
	}
}
