<?php
/**
 * Plugin Name:       Community Resources
 * Plugin URI:        https://github.com/DesignMissoula/community-resources-plugin
 * Description:       A searchable directory of community resources: thrift stores, donation centers, recycling drop-offs, repair shops and haulers.
 * Version:           0.3.3
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            DesignMissoula
 * License:           BSD-3-Clause
 * License URI:       https://opensource.org/licenses/BSD-3-Clause
 * Text Domain:       community-resources-plugin
 * Domain Path:       /languages
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CR_VERSION', '0.3.3' );
define( 'CR_PLUGIN_FILE', __FILE__ );
define( 'CR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CR_PLUGIN_DIR . 'includes/post-types.php';
require_once CR_PLUGIN_DIR . 'includes/terms.php';
require_once CR_PLUGIN_DIR . 'includes/meta-boxes.php';
require_once CR_PLUGIN_DIR . 'includes/settings.php';
require_once CR_PLUGIN_DIR . 'includes/shortcode.php';
require_once CR_PLUGIN_DIR . 'includes/abilities.php';

/**
 * Load translations.
 */
function cr_load_textdomain() {
	load_plugin_textdomain( 'community-resources-plugin', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'cr_load_textdomain' );

/**
 * On activation: register types, create the default taxonomy terms, and flush rewrite rules.
 */
function cr_activate() {
	cr_register_post_types();
	cr_seed_terms();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cr_activate' );

/**
 * Clean up rewrite rules on deactivation.
 */
function cr_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'cr_deactivate' );
