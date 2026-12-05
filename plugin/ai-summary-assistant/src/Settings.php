<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pagina de ajustes en Ajustes > AI Summary.
 * La clave de la API NO se guarda en la base de datos: se lee de la variable
 * de entorno ANTHROPIC_API_KEY (ver docker-compose.yml y .env).
 */
final class Settings {

	public const OPTION_MODEL = 'aisa_model';
	public const GROUP        = 'aisa_settings';
	public const PAGE_SLUG    = 'aisa-settings';
	public const DEFAULT      = 'claude-haiku-5-5';

	/** @return array<string,string> id => etiqueta */
	public static function models(): array {
		return array(
			'claude-haiku-5-5'  => 'Haiku 5.5 (rapido y barato)',
			'claude-sonnet-5-5' => 'Sonnet 5.5',
			'claude-opus-5-5'   => 'Opus 5.5',
		);
	}

	public static function get_model(): string {
		$model = (string) get_option( self::OPTION_MODEL, self::DEFAULT );
		return array_key_exists( $model, self::models() ) ? $model : self::DEFAULT;
	}

	public static function has_api_key(): bool {
		$key = getenv( 'ANTHROPIC_API_KEY' );
		return is_string( $key ) && '' !== $key;
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
	}

	public function add_page(): void {
		add_options_page(
			__( 'AI Summary', 'ai-summary-assistant' ),
			__( 'AI Summary', 'ai-summary-assistant' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	public function register_setting(): void {
		register_setting(
			self::GROUP,
			self::OPTION_MODEL,
			array(
				'type'              => 'string',
				'default'           => self::DEFAULT,
				'sanitize_callback' => array( $this, 'sanitize_model' ),
			)
		);
	}

	/** Lista blanca: solo se aceptan modelos conocidos. */
	public function sanitize_model( mixed $value ): string {
		$value = is_string( $value ) ? sanitize_text_field( $value ) : '';
		return array_key_exists( $value, self::models() ) ? $value : self::DEFAULT;
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$current = self::get_model();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p>
				<?php esc_html_e( 'Clave de la API:', 'ai-summary-assistant' ); ?>
				<strong>
					<?php
					echo esc_html(
						self::has_api_key()
							? __( 'configurada (variable de entorno)', 'ai-summary-assistant' )
							: __( 'NO configurada. Define ANTHROPIC_API_KEY en .env', 'ai-summary-assistant' )
					);
					?>
				</strong>
			</p>
			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="aisa_model"><?php esc_html_e( 'Modelo', 'ai-summary-assistant' ); ?></label></th>
						<td>
							<select id="aisa_model" name="<?php echo esc_attr( self::OPTION_MODEL ); ?>">
								<?php foreach ( self::models() as $id => $label ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current, $id ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
