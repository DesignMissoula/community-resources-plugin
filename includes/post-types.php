<?php
/**
 * Custom post type and taxonomy registration.
 *
 * Post type:  community_resource  (a business or organization listing)
 * Taxonomies: resource_service    (Donate, Shop, Recycle & dispose, Repair, Haul & move)
 *             resource_category   (item types: Furniture, Appliances, Clothing, ...)
 *             resource_feature    (Tax-deductible receipt, Donation pickup, Delivery, ...)
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register a checkbox-style taxonomy attached to community_resource.
 *
 * @param string $taxonomy Taxonomy key.
 * @param string $slug     Rewrite slug.
 * @param array  $labels   Labels: name, singular_name, add_new_item, edit_item, search_items, all_items, not_found.
 */
function cr_register_taxonomy( $taxonomy, $slug, $labels ) {
	register_taxonomy(
		$taxonomy,
		'community_resource',
		array(
			'labels'            => $labels,
			'hierarchical'      => true, // Checkbox UI in the editor.
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => $slug ),
		)
	);
}

/**
 * Register the post type and taxonomies.
 */
function cr_register_post_types() {
	register_post_type(
		'community_resource',
		array(
			'labels'       => array(
				'name'                  => __( 'Community Resources', 'community-resources-plugin' ),
				'singular_name'         => __( 'Community Resource', 'community-resources-plugin' ),
				'add_new_item'          => __( 'Add New Resource', 'community-resources-plugin' ),
				'edit_item'             => __( 'Edit Resource', 'community-resources-plugin' ),
				'new_item'              => __( 'New Resource', 'community-resources-plugin' ),
				'view_item'             => __( 'View Resource', 'community-resources-plugin' ),
				'search_items'          => __( 'Search Resources', 'community-resources-plugin' ),
				'not_found'             => __( 'No resources found.', 'community-resources-plugin' ),
				'not_found_in_trash'    => __( 'No resources found in Trash.', 'community-resources-plugin' ),
				'all_items'             => __( 'All Resources', 'community-resources-plugin' ),
				'menu_name'             => __( 'Community Resources', 'community-resources-plugin' ),
				'featured_image'        => __( 'Logo', 'community-resources-plugin' ),
				'set_featured_image'    => __( 'Set logo', 'community-resources-plugin' ),
				'remove_featured_image' => __( 'Remove logo', 'community-resources-plugin' ),
				'use_featured_image'    => __( 'Use as logo', 'community-resources-plugin' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'community-resources' ),
			'menu_icon'    => 'dashicons-groups',
			'menu_position' => 20,
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	cr_register_taxonomy(
		'resource_service',
		'resource-service',
		array(
			'name'          => __( 'Services', 'community-resources-plugin' ),
			'singular_name' => __( 'Service', 'community-resources-plugin' ),
			'add_new_item'  => __( 'Add New Service', 'community-resources-plugin' ),
			'edit_item'     => __( 'Edit Service', 'community-resources-plugin' ),
			'search_items'  => __( 'Search Services', 'community-resources-plugin' ),
			'all_items'     => __( 'All Services', 'community-resources-plugin' ),
			'not_found'     => __( 'No services found.', 'community-resources-plugin' ),
		)
	);

	cr_register_taxonomy(
		'resource_category',
		'resource-category',
		array(
			'name'          => __( 'Item Types', 'community-resources-plugin' ),
			'singular_name' => __( 'Item Type', 'community-resources-plugin' ),
			'add_new_item'  => __( 'Add New Item Type', 'community-resources-plugin' ),
			'edit_item'     => __( 'Edit Item Type', 'community-resources-plugin' ),
			'search_items'  => __( 'Search Item Types', 'community-resources-plugin' ),
			'all_items'     => __( 'All Item Types', 'community-resources-plugin' ),
			'not_found'     => __( 'No item types found.', 'community-resources-plugin' ),
		)
	);

	cr_register_taxonomy(
		'resource_feature',
		'resource-feature',
		array(
			'name'          => __( 'Features', 'community-resources-plugin' ),
			'singular_name' => __( 'Feature', 'community-resources-plugin' ),
			'add_new_item'  => __( 'Add New Feature', 'community-resources-plugin' ),
			'edit_item'     => __( 'Edit Feature', 'community-resources-plugin' ),
			'search_items'  => __( 'Search Features', 'community-resources-plugin' ),
			'all_items'     => __( 'All Features', 'community-resources-plugin' ),
			'not_found'     => __( 'No features found.', 'community-resources-plugin' ),
		)
	);
}
add_action( 'init', 'cr_register_post_types' );
