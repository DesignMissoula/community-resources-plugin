<?php
/**
 * WordPress Abilities API integration, so AI assistants (via the MCP Adapter) can manage listings.
 *
 * Abilities:
 *   community-resources/list-terms       Valid slugs for services, item types and features.
 *   community-resources/list-resources   Search / list listings.
 *   community-resources/get-resource     One listing by ID.
 *   community-resources/create-resource  Create a listing (draft by default).
 *   community-resources/update-resource  Update a listing; only the fields given change.
 *
 * Exposed to MCP by default; turn off with:
 *   add_filter( 'cr_abilities_mcp_public', '__return_false' );
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CR_ABILITY_CATEGORY', 'community-resources' );

/**
 * Hook registration, whether or not the Abilities API has already fired its init actions.
 */
function cr_abilities_init() {
	if ( did_action( 'wp_abilities_api_categories_init' ) ) {
		cr_register_ability_category();
	} else {
		add_action( 'wp_abilities_api_categories_init', 'cr_register_ability_category' );
	}

	if ( did_action( 'wp_abilities_api_init' ) ) {
		cr_register_abilities();
	} else {
		add_action( 'wp_abilities_api_init', 'cr_register_abilities' );
	}
}
cr_abilities_init();

/**
 * Register the ability category.
 */
function cr_register_ability_category() {
	if ( ! function_exists( 'wp_register_ability_category' ) ) {
		return;
	}
	wp_register_ability_category(
		CR_ABILITY_CATEGORY,
		array(
			'label'       => __( 'Community Resources', 'community-resources-plugin' ),
			'description' => __( 'Create and manage community resource directory listings.', 'community-resources-plugin' ),
		)
	);
}

/**
 * Input key => taxonomy.
 *
 * @return array
 */
function cr_ability_taxonomies() {
	return array(
		'services'   => 'resource_service',
		'item_types' => 'resource_category',
		'features'   => 'resource_feature',
	);
}

/**
 * Shared ability meta.
 *
 * @param bool $readonly   Whether the ability only reads.
 * @param bool $idempotent Whether repeating the call has no further effect.
 * @return array
 */
function cr_ability_meta( $readonly, $idempotent ) {
	return array(
		'annotations'  => array(
			'readonly'    => $readonly,
			'destructive' => false,
			'idempotent'  => $idempotent,
		),
		'mcp'          => array(
			'public' => (bool) apply_filters( 'cr_abilities_mcp_public', true ),
			'type'   => 'tool',
		),
		// WP Engine AI (wpe-hub) audience: which of its agents may use the ability. '*' = all.
		'power'        => array(
			'plugins' => (array) apply_filters( 'cr_abilities_power_plugins', array( '*' ) ),
		),
		'show_in_rest' => true,
	);
}

/**
 * Editable listing properties (used by create and update).
 *
 * @return array JSON schema properties.
 */
function cr_ability_listing_properties() {
	$props = array(
		'title'       => array(
			'type'        => 'string',
			'description' => 'Business or organization name.',
		),
		'description' => array(
			'type'        => 'string',
			'description' => 'Plain-text description shown on the directory card.',
		),
	);
	foreach ( cr_get_fields() as $meta_key => $field ) {
		$props[ substr( $meta_key, 4 ) ] = array(
			'type'        => 'string',
			'description' => $field[0] . ( $field[3] ? '. ' . $field[3] : '' ),
		);
	}
	$term_help = array(
		'services'   => 'Service slugs, e.g. ["donate","shop"].',
		'item_types' => 'Item type slugs, e.g. ["furniture","appliances"].',
		'features'   => 'Feature slugs, e.g. ["tax-deductible","pickup","nonprofit"].',
	);
	foreach ( $term_help as $key => $help ) {
		$props[ $key ] = array(
			'type'        => 'array',
			'items'       => array( 'type' => 'string' ),
			'description' => $help . ' Replaces the current set. Valid slugs: community-resources/list-terms.',
		);
	}
	$props['status'] = array(
		'type'        => 'string',
		'enum'        => array( 'draft', 'pending', 'publish' ),
		'description' => 'Post status. New listings default to draft.',
	);
	return $props;
}

/**
 * JSON schema of a listing as returned by the abilities.
 *
 * @return array
 */
function cr_ability_resource_schema() {
	$props = array(
		'id'          => array( 'type' => 'integer' ),
		'title'       => array( 'type' => 'string' ),
		'status'      => array( 'type' => 'string' ),
		'description' => array( 'type' => 'string' ),
		'link'        => array( 'type' => 'string' ),
		'edit_link'   => array( 'type' => 'string' ),
		'logo'        => array( 'type' => 'string' ),
	);
	foreach ( array_keys( cr_get_fields() ) as $meta_key ) {
		$props[ substr( $meta_key, 4 ) ] = array( 'type' => 'string' );
	}
	foreach ( array_keys( cr_ability_taxonomies() ) as $key ) {
		$props[ $key ] = array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		);
	}
	return array(
		'type'       => 'object',
		'properties' => $props,
	);
}

/**
 * Format a listing for output.
 *
 * @param WP_Post $post Listing.
 * @return array
 */
function cr_ability_format( $post ) {
	$out = array(
		'id'          => $post->ID,
		'title'       => $post->post_title,
		'status'      => $post->post_status,
		'description' => $post->post_content,
		'link'        => (string) get_permalink( $post ),
		'edit_link'   => (string) get_edit_post_link( $post->ID, 'raw' ),
		'logo'        => (string) get_the_post_thumbnail_url( $post, 'medium' ),
	);
	foreach ( array_keys( cr_get_fields() ) as $meta_key ) {
		$out[ substr( $meta_key, 4 ) ] = (string) get_post_meta( $post->ID, $meta_key, true );
	}
	foreach ( cr_ability_taxonomies() as $key => $taxonomy ) {
		$out[ $key ] = cr_post_terms( $post->ID, $taxonomy );
	}
	return $out;
}

/**
 * Reject unknown term slugs so they aren't silently created.
 *
 * @param array $input Ability input.
 * @return true|WP_Error
 */
function cr_ability_validate_terms( $input ) {
	$unknown = array();
	foreach ( cr_ability_taxonomies() as $key => $taxonomy ) {
		foreach ( (array) ( $input[ $key ] ?? array() ) as $slug ) {
			if ( ! term_exists( sanitize_title( $slug ), $taxonomy ) ) {
				$unknown[] = $key . ': ' . $slug;
			}
		}
	}
	if ( $unknown ) {
		return new WP_Error(
			'cr_unknown_terms',
			sprintf( 'Unknown slugs (%s). Call community-resources/list-terms for valid slugs, or add the term in WordPress first.', implode( ', ', $unknown ) )
		);
	}
	return true;
}

/**
 * Check the user may set the requested status.
 *
 * @param array $input Ability input.
 * @return true|WP_Error
 */
function cr_ability_check_status( $input ) {
	if ( 'publish' === ( $input['status'] ?? '' ) && ! current_user_can( 'publish_posts' ) ) {
		return new WP_Error( 'cr_cannot_publish', 'You are not allowed to publish listings. Use draft or pending.' );
	}
	return true;
}

/**
 * Save meta fields and terms present in the input.
 *
 * @param int   $post_id Listing ID.
 * @param array $input   Ability input.
 */
function cr_ability_apply( $post_id, $input ) {
	foreach ( cr_get_fields() as $meta_key => $field ) {
		$key = substr( $meta_key, 4 );
		if ( ! array_key_exists( $key, $input ) ) {
			continue;
		}
		$value = call_user_func( $field[2], (string) $input[ $key ] );
		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_key );
		} else {
			update_post_meta( $post_id, $meta_key, $value );
		}
	}
	foreach ( cr_ability_taxonomies() as $key => $taxonomy ) {
		if ( isset( $input[ $key ] ) ) {
			wp_set_object_terms( $post_id, array_values( array_map( 'sanitize_title', (array) $input[ $key ] ) ), $taxonomy );
		}
	}
}

/**
 * Get a listing the current user may edit, or an error.
 *
 * @param int $id Listing ID.
 * @return WP_Post|WP_Error
 */
function cr_ability_get_editable( $id ) {
	$post = get_post( absint( $id ) );
	if ( ! $post || 'community_resource' !== $post->post_type ) {
		return new WP_Error( 'cr_not_found', 'No community resource with that ID.' );
	}
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return new WP_Error( 'cr_forbidden', 'You are not allowed to edit this listing.' );
	}
	return $post;
}

/**
 * Permission: can edit listings.
 *
 * @return bool
 */
function cr_ability_can_edit() {
	return current_user_can( 'edit_posts' );
}

/**
 * Register the abilities.
 */
function cr_register_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) ) {
		return;
	}

	$resource = cr_ability_resource_schema();
	$terms    = array(
		'type'  => 'array',
		'items' => array(
			'type'       => 'object',
			'properties' => array(
				'slug'        => array( 'type' => 'string' ),
				'name'        => array( 'type' => 'string' ),
				'keywords'    => array( 'type' => 'string' ),
				'short_label' => array( 'type' => 'string' ),
			),
		),
	);

	wp_register_ability(
		'community-resources/list-terms',
		array(
			'label'               => __( 'List community resource terms', 'community-resources-plugin' ),
			'description'         => 'Lists the valid slugs for services (Donate, Shop, ...), item types (Furniture, Appliances, ...) and features (Tax-deductible receipt, Donation pickup, ...). Use these slugs when creating or updating listings.',
			'category'            => CR_ABILITY_CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(),
				'additionalProperties' => false,
				'default'              => (object) array(),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'services'   => $terms,
					'item_types' => $terms,
					'features'   => $terms,
				),
			),
			'execute_callback'    => 'cr_ability_list_terms',
			'permission_callback' => 'cr_ability_can_edit',
			'meta'                => cr_ability_meta( true, true ),
		)
	);

	wp_register_ability(
		'community-resources/list-resources',
		array(
			'label'               => __( 'List community resources', 'community-resources-plugin' ),
			'description'         => 'Lists community resource listings, optionally filtered by search text, status or term slug. Returns all fields for each listing.',
			'category'            => CR_ABILITY_CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'search'    => array(
						'type'        => 'string',
						'description' => 'Text to search titles and descriptions.',
					),
					'status'    => array(
						'type'    => 'string',
						'enum'    => array( 'any', 'publish', 'draft', 'pending' ),
						'default' => 'any',
					),
					'service'   => array(
						'type'        => 'string',
						'description' => 'Service slug filter.',
					),
					'item_type' => array(
						'type'        => 'string',
						'description' => 'Item type slug filter.',
					),
					'feature'   => array(
						'type'        => 'string',
						'description' => 'Feature slug filter.',
					),
					'per_page'  => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 100,
					),
					'page'      => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
				),
				'additionalProperties' => false,
				'default'              => (object) array(),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'total'     => array( 'type' => 'integer' ),
					'resources' => array(
						'type'  => 'array',
						'items' => $resource,
					),
				),
			),
			'execute_callback'    => 'cr_ability_list_resources',
			'permission_callback' => 'cr_ability_can_edit',
			'meta'                => cr_ability_meta( true, true ),
		)
	);

	wp_register_ability(
		'community-resources/get-resource',
		array(
			'label'               => __( 'Get a community resource', 'community-resources-plugin' ),
			'description'         => 'Gets one community resource listing by ID.',
			'category'            => CR_ABILITY_CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'id' => array(
						'type'        => 'integer',
						'description' => 'Listing ID.',
					),
				),
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $resource,
			'execute_callback'    => 'cr_ability_get_resource',
			'permission_callback' => 'cr_ability_can_edit',
			'meta'                => cr_ability_meta( true, true ),
		)
	);

	wp_register_ability(
		'community-resources/create-resource',
		array(
			'label'               => __( 'Create a community resource', 'community-resources-plugin' ),
			'description'         => 'Creates a community resource directory listing (a business or organization that takes donations, sells second-hand goods, recycles, repairs or hauls). Saved as a draft unless status is "publish". Fails if a listing with the same title already exists; use update-resource for that. Term slugs must come from community-resources/list-terms.',
			'category'            => CR_ABILITY_CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => cr_ability_listing_properties(),
				'required'             => array( 'title' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $resource,
			'execute_callback'    => 'cr_ability_create_resource',
			'permission_callback' => 'cr_ability_can_edit',
			'meta'                => cr_ability_meta( false, false ),
		)
	);

	$update_props       = cr_ability_listing_properties();
	$update_props['id'] = array(
		'type'        => 'integer',
		'description' => 'Listing ID to update.',
	);
	wp_register_ability(
		'community-resources/update-resource',
		array(
			'label'               => __( 'Update a community resource', 'community-resources-plugin' ),
			'description'         => 'Updates a community resource listing. Only the fields given are changed; an empty string clears a field; a term array replaces that set of terms.',
			'category'            => CR_ABILITY_CATEGORY,
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => $update_props,
				'required'             => array( 'id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => $resource,
			'execute_callback'    => 'cr_ability_update_resource',
			'permission_callback' => 'cr_ability_can_edit',
			'meta'                => cr_ability_meta( false, true ),
		)
	);
}

/**
 * Execute: list-terms.
 *
 * @return array
 */
function cr_ability_list_terms() {
	$out = array();
	foreach ( cr_ability_taxonomies() as $key => $taxonomy ) {
		$out[ $key ] = array();
		foreach ( cr_get_all_terms( $taxonomy ) as $term ) {
			$row = array(
				'slug' => $term->slug,
				'name' => $term->name,
			);
			if ( 'resource_category' === $taxonomy ) {
				$row['keywords'] = (string) get_term_meta( $term->term_id, 'cr_keywords', true );
			} elseif ( 'resource_feature' === $taxonomy ) {
				$row['short_label'] = (string) get_term_meta( $term->term_id, 'cr_short_label', true );
			}
			$out[ $key ][] = $row;
		}
	}
	return $out;
}

/**
 * Execute: list-resources.
 *
 * @param array|null $input Input.
 * @return array
 */
function cr_ability_list_resources( $input = null ) {
	$input = (array) $input;
	$args  = array(
		'post_type'      => 'community_resource',
		'post_status'    => ( $input['status'] ?? 'any' ) === 'any' ? array( 'publish', 'draft', 'pending', 'future', 'private' ) : $input['status'],
		'posts_per_page' => min( 100, max( 1, (int) ( $input['per_page'] ?? 100 ) ) ),
		'paged'          => max( 1, (int) ( $input['page'] ?? 1 ) ),
		'orderby'        => 'title',
		'order'          => 'ASC',
	);
	if ( ! empty( $input['search'] ) ) {
		$args['s'] = $input['search'];
	}
	$tax_query = array();
	foreach ( array(
		'service'   => 'resource_service',
		'item_type' => 'resource_category',
		'feature'   => 'resource_feature',
	) as $key => $taxonomy ) {
		if ( ! empty( $input[ $key ] ) ) {
			$tax_query[] = array(
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => sanitize_title( $input[ $key ] ),
			);
		}
	}
	if ( $tax_query ) {
		$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	}

	$query = new WP_Query( $args );
	return array(
		'total'     => (int) $query->found_posts,
		'resources' => array_map( 'cr_ability_format', $query->posts ),
	);
}

/**
 * Execute: get-resource.
 *
 * @param array $input Input.
 * @return array|WP_Error
 */
function cr_ability_get_resource( $input ) {
	$post = cr_ability_get_editable( $input['id'] ?? 0 );
	return is_wp_error( $post ) ? $post : cr_ability_format( $post );
}

/**
 * Execute: create-resource.
 *
 * @param array $input Input.
 * @return array|WP_Error
 */
function cr_ability_create_resource( $input ) {
	$input = (array) $input;
	$title = sanitize_text_field( $input['title'] ?? '' );
	if ( '' === $title ) {
		return new WP_Error( 'cr_missing_title', 'A title is required.' );
	}

	foreach ( array( cr_ability_validate_terms( $input ), cr_ability_check_status( $input ) ) as $check ) {
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	$existing = get_posts(
		array(
			'post_type'      => 'community_resource',
			'post_status'    => 'any',
			'title'          => $title,
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	if ( $existing ) {
		return new WP_Error( 'cr_duplicate', sprintf( 'A listing titled "%s" already exists (ID %d). Use community-resources/update-resource to change it.', $title, $existing[0] ) );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'community_resource',
			'post_status'  => $input['status'] ?? 'draft',
			'post_title'   => $title,
			'post_content' => sanitize_textarea_field( $input['description'] ?? '' ),
		),
		true
	);
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}

	cr_ability_apply( $post_id, $input );
	return cr_ability_format( get_post( $post_id ) );
}

/**
 * Execute: update-resource.
 *
 * @param array $input Input.
 * @return array|WP_Error
 */
function cr_ability_update_resource( $input ) {
	$input = (array) $input;
	$post  = cr_ability_get_editable( $input['id'] ?? 0 );
	if ( is_wp_error( $post ) ) {
		return $post;
	}

	foreach ( array( cr_ability_validate_terms( $input ), cr_ability_check_status( $input ) ) as $check ) {
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	$postarr = array( 'ID' => $post->ID );
	if ( isset( $input['title'] ) ) {
		$postarr['post_title'] = sanitize_text_field( $input['title'] );
	}
	if ( isset( $input['description'] ) ) {
		$postarr['post_content'] = sanitize_textarea_field( $input['description'] );
	}
	if ( isset( $input['status'] ) ) {
		$postarr['post_status'] = $input['status'];
	}
	if ( count( $postarr ) > 1 ) {
		$result = wp_update_post( $postarr, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
	}

	cr_ability_apply( $post->ID, $input );
	return cr_ability_format( get_post( $post->ID ) );
}
