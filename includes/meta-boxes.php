<?php
/**
 * Listing details meta box for community resources.
 *
 * Title = business name, editor = description, featured image = logo,
 * Services / Item Types / Features = taxonomies. Everything else lives here.
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field definitions: meta key => [ label, input type, sanitize callback, description ].
 *
 * @return array
 */
function cr_get_fields() {
	return array(
		'_cr_address'      => array( __( 'Address', 'community-resources-plugin' ), 'text', 'sanitize_text_field', '' ),
		'_cr_phone'        => array( __( 'Phone', 'community-resources-plugin' ), 'text', 'sanitize_text_field', '' ),
		'_cr_email'        => array( __( 'Email', 'community-resources-plugin' ), 'email', 'sanitize_email', '' ),
		'_cr_website'      => array( __( 'Website', 'community-resources-plugin' ), 'url', 'esc_url_raw', '' ),
		'_cr_hours'        => array( __( 'Hours', 'community-resources-plugin' ), 'textarea', 'sanitize_textarea_field', '' ),
		'_cr_not_accepted' => array( __( 'Items not accepted', 'community-resources-plugin' ), 'textarea', 'sanitize_textarea_field', __( 'Comma-separated. Searching for one of these hides this listing, e.g. “mattresses, tube tvs, cribs”.', 'community-resources-plugin' ) ),
		'_cr_check_note'   => array( __( 'Check note', 'community-resources-plugin' ), 'text', 'sanitize_text_field', __( 'Optional highlighted note on the card, e.g. “Call to confirm hours”.', 'community-resources-plugin' ) ),
	);
}

/**
 * Register the fields as post meta so they are available in the REST API / block editor.
 */
function cr_register_meta() {
	foreach ( cr_get_fields() as $key => $field ) {
		register_post_meta(
			'community_resource',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => $field[2],
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'cr_register_meta' );

/**
 * Add the meta box.
 */
function cr_add_meta_box() {
	add_meta_box(
		'cr_details',
		__( 'Listing Details', 'community-resources-plugin' ),
		'cr_render_meta_box',
		'community_resource',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'cr_add_meta_box' );

/**
 * Render the meta box.
 *
 * @param WP_Post $post Current post.
 */
function cr_render_meta_box( $post ) {
	wp_nonce_field( 'cr_save_details', 'cr_details_nonce' );

	echo '<table class="form-table"><tbody>';
	foreach ( cr_get_fields() as $key => $field ) {
		list( $label, $type, , $description ) = $field;
		$value = get_post_meta( $post->ID, $key, true );
		$id    = esc_attr( ltrim( $key, '_' ) );

		echo '<tr><th scope="row"><label for="' . $id . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea class="large-text" rows="3" id="' . $id . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input class="large-text" type="' . esc_attr( $type ) . '" id="' . $id . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" />';
		}
		if ( $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

/**
 * Save meta box values.
 *
 * @param int $post_id Post ID.
 */
function cr_save_meta_box( $post_id ) {
	if ( ! isset( $_POST['cr_details_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['cr_details_nonce'] ), 'cr_save_details' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( cr_get_fields() as $key => $field ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$value = call_user_func( $field[2], wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
	}
}
add_action( 'save_post_community_resource', 'cr_save_meta_box' );
