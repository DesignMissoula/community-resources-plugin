<?php
/**
 * Directory settings page (Community Resources → Settings).
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setting fields: key => [ label, type, default, description ].
 *
 * @return array
 */
function cr_setting_fields() {
	return array(
		'heading'     => array( __( 'Heading', 'community-resources-plugin' ), 'text', 'Donating, Recycling & Second Hand Shopping in Missoula', '' ),
		'intro'       => array( __( 'Intro', 'community-resources-plugin' ), 'textarea', 'Find who takes your donations, who sells what you need, and where to recycle, repair or haul the rest.', '' ),
		'form_url'    => array( __( 'Listing form URL', 'community-resources-plugin' ), 'url', 'https://docs.google.com/forms/d/e/1FAIpQLSdh8bENLjVgZDxDEKpfwjZ54kWhMBuL_r1VOoO1QiS-gpE4QQ/viewform', __( 'Where businesses send new listings or corrections. Leave blank to hide the links.', 'community-resources-plugin' ) ),
		'form_label'  => array( __( 'Listing link text', 'community-resources-plugin' ), 'text', 'Add or update your listing', '' ),
		'form_lead'   => array( __( 'Text before the header link', 'community-resources-plugin' ), 'text', 'Run a business or organization?', '' ),
		'cta'         => array( __( 'Footer call to action', 'community-resources-plugin' ), 'textarea', '<strong>Is your business listed, or should it be?</strong> Send us new info, changes or corrections.', __( 'Basic HTML allowed.', 'community-resources-plugin' ) ),
		'footer_note' => array( __( 'Footer note', 'community-resources-plugin' ), 'textarea', '<strong>Listings compiled December 2026; contact details web-checked December 16, 2026.</strong> Hours, fees and accepted items change — call ahead before you load the truck.', __( 'Basic HTML allowed.', 'community-resources-plugin' ) ),
		'popular'     => array( __( 'Popular searches', 'community-resources-plugin' ), 'text', 'couch, refrigerator, baby clothes, lumber, old TV, bike', __( 'Comma-separated quick-search buttons. Leave blank to hide.', 'community-resources-plugin' ) ),
	);
}

/**
 * Current settings merged over defaults. A field saved blank stays blank.
 *
 * @return array
 */
function cr_get_settings() {
	$defaults = array();
	foreach ( cr_setting_fields() as $key => $field ) {
		$defaults[ $key ] = $field[2];
	}
	$saved = get_option( 'cr_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * Sanitize settings on save.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function cr_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$out   = array();
	foreach ( cr_setting_fields() as $key => $field ) {
		$value = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
		if ( 'url' === $field[1] ) {
			$out[ $key ] = esc_url_raw( $value );
		} elseif ( in_array( $key, array( 'cta', 'footer_note' ), true ) ) {
			$out[ $key ] = wp_kses_post( $value );
		} elseif ( 'textarea' === $field[1] ) {
			$out[ $key ] = sanitize_textarea_field( $value );
		} else {
			$out[ $key ] = sanitize_text_field( $value );
		}
	}
	return $out;
}

/**
 * Register the option.
 */
function cr_register_settings() {
	register_setting(
		'cr_settings_group',
		'cr_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'cr_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'cr_register_settings' );

/**
 * Add the settings submenu.
 */
function cr_add_settings_page() {
	add_submenu_page(
		'edit.php?post_type=community_resource',
		__( 'Directory Settings', 'community-resources-plugin' ),
		__( 'Settings', 'community-resources-plugin' ),
		'manage_options',
		'cr-settings',
		'cr_render_settings_page'
	);
}
add_action( 'admin_menu', 'cr_add_settings_page' );

/**
 * Render the settings page.
 */
function cr_render_settings_page() {
	$settings = cr_get_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Directory Settings', 'community-resources-plugin' ); ?></h1>
		<p><?php echo wp_kses_post( __( 'Add the directory to any page with the <code>[community_resources]</code> shortcode. Optional attributes: <code>heading</code>, <code>intro</code>, and <code>category</code> (comma-separated item type slugs to limit the listings).', 'community-resources-plugin' ) ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'cr_settings_group' ); ?>
			<table class="form-table"><tbody>
			<?php foreach ( cr_setting_fields() as $key => $field ) : ?>
				<tr>
					<th scope="row"><label for="cr-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
					<td>
						<?php if ( 'textarea' === $field[1] ) : ?>
							<textarea class="large-text" rows="3" id="cr-<?php echo esc_attr( $key ); ?>" name="cr_settings[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $settings[ $key ] ); ?></textarea>
						<?php else : ?>
							<input class="large-text" type="<?php echo esc_attr( $field[1] ); ?>" id="cr-<?php echo esc_attr( $key ); ?>" name="cr_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>" />
						<?php endif; ?>
						<?php if ( $field[3] ) : ?>
							<p class="description"><?php echo esc_html( $field[3] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
