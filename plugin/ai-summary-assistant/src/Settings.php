<?php
declare( strict_types=1 );

namespace AiSummaryAssistant;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pagina de ajustes en Ajustes > AI Summary.
 * Las claves de API NO se guardan en la base de datos: se leen de una constante de
 * wp-config.php o de variables de entorno (ver docker-compose.yml y .env).
 */
final class Settings {

	public const OPTION_MODEL = 'aisa_model';
	public const GROUP        = 'aisa_settings';
	public const PAGE_SLUG    = 'aisa-settings';

	public const PROVIDER_GROQ   = 'groq';
	public const PROVIDER_CLAUDE = 'claude';

	/** Variable de entorno de cada proveedor. */
	private const ENV_KEYS = array(
		self::PROVIDER_GROQ   => 'GROQ_API_KEY',
		self::PROVIDER_CLAUDE => 'ANTHROPIC_API_KEY',
	);

	/**
	 * Proveedor => etiqueta y modelos (id => etiqueta).
	 *
	 * @return array<string,array{label:string,models:array<string,string>}>
	 */
	public static function providers(): array {
		return array(
			self::PROVIDER_GROQ   => array(
				'label'  => 'Groq (capa gratuita)',
				'models' => array(
					'openai/gpt-oss-20b'  => 'GPT-OSS 20B (rapido)',
					'openai/gpt-oss-120b' => 'GPT-OSS 120B',
					'qwen/qwen3.8-27b'    => 'Qwen 3.8 27B',
				),
			),
			self::PROVIDER_CLAUDE => array(
				'label'  => 'Claude (Anthropic, de pago)',
				'models' => array(
					'claude-haiku-5-5'  => 'Haiku 5.5 (rapido y barato)',
					'claude-sonnet-5-5' => 'Sonnet 5.5',
					'claude-opus-5-5'   => 'Opus 5.5',
				),
			),
		);
	}

	/** Proveedor al que pertenece un modelo, o null si el modelo es desconocido. */
	public static function provider_for( string $model ): ?string {
		foreach ( self::providers() as $provider => $info ) {
			if ( array_key_exists( $model, $info['models'] ) ) {
				return $provider;
			}
		}
		return null;
	}

	/**
	 * Clave de API del proveedor, o cadena vacia si no esta configurada.
	 * Orden: constante en wp-config.php (lo habitual en hostings compartidos) y,
	 * si no existe, variable de entorno (Docker, servidores propios).
	 * Nunca se guarda en la base de datos.
	 */
	public static function api_key_for( string $provider ): string {
		$name = self::ENV_KEYS[ $provider ] ?? null;
		if ( null === $name ) {
			return '';
		}
		if ( defined( $name ) && is_string( constant( $name ) ) && '' !== constant( $name ) ) {
			return (string) constant( $name );
		}
		$key = getenv( $name );
		return is_string( $key ) ? $key : '';
	}

	/** Modelo por defecto: el primero de Groq si hay clave de Groq, si no Haiku. */
	public static function default_model(): string {
		return '' !== self::api_key_for( self::PROVIDER_GROQ ) ? 'openai/gpt-oss-20b' : 'claude-haiku-5-5';
	}

	public static function get_model(): string {
		$model = (string) get_option( self::OPTION_MODEL, '' );
		return null !== self::provider_for( $model ) ? $model : self::default_model();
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
				'sanitize_callback' => array( $this, 'sanitize_model' ),
			)
		);
	}

	/** Lista blanca: solo se aceptan modelos conocidos. */
	public function sanitize_model( mixed $value ): string {
		$value = is_string( $value ) ? sanitize_text_field( $value ) : '';
		return null !== self::provider_for( $value ) ? $value : self::default_model();
	}

	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$current = self::get_model();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<h2><?php esc_html_e( 'Claves de API', 'ai-summary-assistant' ); ?></h2>
			<ul>
				<?php foreach ( self::providers() as $provider => $info ) : ?>
					<li>
						<?php echo esc_html( $info['label'] ); ?>:
						<strong>
							<?php
							echo esc_html(
								'' !== self::api_key_for( $provider )
									? __( 'configurada', 'ai-summary-assistant' )
									: __( 'no configurada (define la constante en wp-config.php o la variable de entorno)', 'ai-summary-assistant' )
							);
							?>
						</strong>
					</li>
				<?php endforeach; ?>
			</ul>
			<form method="post" action="options.php">
				<?php settings_fields( self::GROUP ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="aisa_model"><?php esc_html_e( 'Modelo', 'ai-summary-assistant' ); ?></label></th>
						<td>
							<select id="aisa_model" name="<?php echo esc_attr( self::OPTION_MODEL ); ?>">
								<?php foreach ( self::providers() as $info ) : ?>
									<optgroup label="<?php echo esc_attr( $info['label'] ); ?>">
										<?php foreach ( $info['models'] as $id => $label ) : ?>
											<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $current, $id ); ?>>
												<?php echo esc_html( $label ); ?>
											</option>
										<?php endforeach; ?>
									</optgroup>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Si el proveedor del modelo no tiene clave, se usa un resumidor local de prueba.', 'ai-summary-assistant' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
