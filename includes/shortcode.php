<?php
/**
 * Front end: the [community_resources] directory shortcode and single-listing details.
 *
 * Usage: [community_resources]
 *        [community_resources heading="Where to donate" category="furniture,appliances"]
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register front-end assets; enqueue the stylesheet on single listings.
 */
function cr_register_assets() {
	wp_register_style( 'community-resources', CR_PLUGIN_URL . 'assets/css/community-resources.css', array(), CR_VERSION );
	wp_register_script( 'community-resources', CR_PLUGIN_URL . 'assets/js/directory.js', array(), CR_VERSION, true );

	// Load the stylesheet in <head> on the resource pages (the archive template prints the directory).
	if ( is_singular( 'community_resource' ) || is_post_type_archive( 'community_resource' ) ) {
		wp_enqueue_style( 'community-resources' );
	}
}
add_action( 'wp_enqueue_scripts', 'cr_register_assets' );

/**
 * Decode HTML entities for text handed to the directory script, which escapes on output.
 * WordPress stores term names with "&" as "&amp;"; without this the page shows "&amp;".
 *
 * @param string $text Text that may contain HTML entities.
 * @return string
 */
function cr_plain_text( $text ) {
	return html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Terms of a taxonomy, ordered by creation, as WP_Term objects.
 *
 * @param string $taxonomy Taxonomy key.
 * @return WP_Term[]
 */
function cr_get_all_terms( $taxonomy ) {
	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'term_id',
		)
	);
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * Terms attached to a post.
 *
 * @param int    $post_id  Post ID.
 * @param string $taxonomy Taxonomy key.
 * @param string $field    Term field to return (slug or name).
 * @return string[]
 */
function cr_post_terms( $post_id, $taxonomy, $field = 'slug' ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return is_array( $terms ) ? array_values( wp_list_pluck( $terms, $field ) ) : array();
}

/**
 * Build the data the directory script needs.
 *
 * @param string $category Optional comma-separated item type slugs to limit listings.
 * @return array
 */
function cr_get_directory_data( $category = '' ) {
	$services = array();
	foreach ( cr_get_all_terms( 'resource_service' ) as $term ) {
		$services[ $term->slug ] = cr_plain_text( $term->name );
	}

	$cats  = array();
	$words = array();
	foreach ( cr_get_all_terms( 'resource_category' ) as $term ) {
		$cats[ $term->slug ]  = cr_plain_text( $term->name );
		$words[ $term->slug ] = (string) get_term_meta( $term->term_id, 'cr_keywords', true );
	}

	$features = array();
	foreach ( cr_get_all_terms( 'resource_feature' ) as $term ) {
		$short                     = (string) get_term_meta( $term->term_id, 'cr_short_label', true );
		$features[ $term->slug ] = array(
			'label' => cr_plain_text( $term->name ),
			'short' => cr_plain_text( '' !== $short ? $short : $term->name ),
		);
	}

	$args = array(
		'post_type'      => 'community_resource',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	);
	if ( '' !== $category ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'resource_category',
				'field'    => 'slug',
				'terms'    => array_map( 'sanitize_title', explode( ',', $category ) ),
			),
		);
	}

	$items = array();
	foreach ( get_posts( $args ) as $post ) {
		$id      = $post->ID;
		$items[] = array(
			'n'  => cr_plain_text( $post->post_title ),
			'd'  => cr_plain_text( trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) ),
			'a'  => cr_plain_text( get_post_meta( $id, '_cr_address', true ) ),
			'p'  => cr_plain_text( get_post_meta( $id, '_cr_phone', true ) ),
			'e'  => get_post_meta( $id, '_cr_email', true ),
			'w'  => get_post_meta( $id, '_cr_website', true ),
			'h'  => cr_plain_text( get_post_meta( $id, '_cr_hours', true ) ),
			'no' => cr_plain_text( get_post_meta( $id, '_cr_not_accepted', true ) ),
			'x'  => cr_plain_text( get_post_meta( $id, '_cr_check_note', true ) ),
			'lg' => (string) get_the_post_thumbnail_url( $id, 'medium' ),
			'u'  => get_permalink( $id ),
			's'  => cr_post_terms( $id, 'resource_service' ),
			'c'  => cr_post_terms( $id, 'resource_category' ),
			'f'  => cr_post_terms( $id, 'resource_feature' ),
		);
	}

	return array(
		'services' => (object) $services,
		'cats'     => (object) $cats,
		'words'    => (object) $words,
		'features' => (object) $features,
		'items'    => $items,
		'priority' => 'tax-deductible', // Listings with this feature sort first.
		'i18n'     => array(
			'everything' => __( 'Everything', 'community-resources-plugin' ),
			'all'        => __( 'All listings', 'community-resources-plugin' ),
			/* translators: 1: number shown, 2: total number */
			'count'      => __( '%1$s of %2$s places', 'community-resources-plugin' ),
			/* translators: %s: list of matched item types */
			'matching'   => __( 'matching %s', 'community-resources-plugin' ),
			'empty'      => __( 'Nothing matches yet. Try a broader word, or clear a filter.', 'community-resources-plugin' ),
			'gap'        => __( 'Address & phone details to come', 'community-resources-plugin' ),
			'items'      => __( 'Items:', 'community-resources-plugin' ),
			'check'      => __( 'Check:', 'community-resources-plugin' ),
			'logo'       => __( '%s logo', 'community-resources-plugin' ),
		),
	);
}

/**
 * Render the directory.
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function cr_shortcode( $atts ) {
	$settings = cr_get_settings();
	$atts     = shortcode_atts(
		array(
			'heading'  => $settings['heading'],
			'intro'    => $settings['intro'],
			'category'    => '',
			'heading_tag' => 'h2',
		),
		$atts,
		'community_resources'
	);
	$heading_tag = in_array( $atts['heading_tag'], array( 'h1', 'h2', 'h3' ), true ) ? $atts['heading_tag'] : 'h2';

	wp_enqueue_style( 'community-resources' );
	wp_enqueue_script( 'community-resources' );

	$data    = cr_get_directory_data( $atts['category'] );
	$popular = array_filter( array_map( 'trim', explode( ',', $settings['popular'] ) ) );

	ob_start();
	?>
	<div class="crd">
		<script type="application/json" class="crd-data"><?php echo wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ); ?></script>
		<div class="crd-hero">
			<?php if ( $atts['heading'] ) : ?>
				<<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- allow-listed. ?> class="crd-title"><?php echo esc_html( $atts['heading'] ); ?></<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php endif; ?>
			<?php if ( $atts['intro'] ) : ?>
				<p class="crd-intro"><?php echo esc_html( $atts['intro'] ); ?></p>
			<?php endif; ?>
			<?php if ( $settings['form_url'] && $settings['form_label'] ) : ?>
				<p class="crd-addl"><?php echo esc_html( $settings['form_lead'] ); ?> <a href="<?php echo esc_url( $settings['form_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $settings['form_label'] ); ?></a></p>
			<?php endif; ?>
			<form class="crd-sbox" role="search">
				<input class="crd-q" type="search" placeholder="<?php esc_attr_e( 'Try “couch”, “kids clothes”, “old TV”…', 'community-resources-plugin' ); ?>" aria-label="<?php esc_attr_e( 'Search items or places', 'community-resources-plugin' ); ?>" autocomplete="off">
				<button type="submit"><?php esc_html_e( 'Search', 'community-resources-plugin' ); ?></button>
			</form>
			<?php if ( $popular ) : ?>
				<div class="crd-try"><?php esc_html_e( 'Popular:', 'community-resources-plugin' ); ?>
					<?php foreach ( $popular as $term ) : ?>
						<button type="button" data-q="<?php echo esc_attr( $term ); ?>"><?php echo esc_html( $term ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<div class="crd-modes" role="radiogroup" aria-label="<?php esc_attr_e( 'What do you want to do?', 'community-resources-plugin' ); ?>"></div>
		</div>
		<div class="crd-filters" role="group" aria-label="<?php esc_attr_e( 'Filters', 'community-resources-plugin' ); ?>">
			<div class="crd-filter-row">
				<span class="crd-filter-label"><?php esc_html_e( 'Must offer', 'community-resources-plugin' ); ?></span>
				<div class="crd-chips crd-flags"></div>
			</div>
			<div class="crd-filter-row">
				<span class="crd-filter-label"><?php esc_html_e( 'Item type', 'community-resources-plugin' ); ?></span>
				<div class="crd-chips crd-cats"></div>
			</div>
			<button class="crd-clear" type="button"><?php esc_html_e( 'Clear all filters', 'community-resources-plugin' ); ?></button>
		</div>
		<div class="crd-results" aria-live="polite">
			<div class="crd-bar"><h2 class="crd-heading"></h2><p class="crd-count"></p></div>
			<div class="crd-grid"></div>
		</div>
		<?php if ( ( $settings['form_url'] && $settings['cta'] ) || $settings['footer_note'] ) : ?>
			<div class="crd-foot">
				<?php if ( $settings['form_url'] && $settings['cta'] ) : ?>
					<div class="crd-upd"><p><?php echo wp_kses_post( $settings['cta'] ); ?></p><a href="<?php echo esc_url( $settings['form_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $settings['form_label'] ); ?></a></div>
				<?php endif; ?>
				<?php if ( $settings['footer_note'] ) : ?>
					<p><?php echo wp_kses_post( $settings['footer_note'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'community_resources', 'cr_shortcode' );

/**
 * Append listing details below the description on single resource pages.
 *
 * @param string $content Post content.
 * @return string
 */
function cr_single_details( $content ) {
	if ( ! is_singular( 'community_resource' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$id      = get_the_ID();
	$phone   = get_post_meta( $id, '_cr_phone', true );
	$email   = get_post_meta( $id, '_cr_email', true );
	$website = get_post_meta( $id, '_cr_website', true );
	$rows    = array(
		__( 'Services', 'community-resources-plugin' )           => esc_html( implode( ', ', cr_post_terms( $id, 'resource_service', 'name' ) ) ),
		__( 'Offers', 'community-resources-plugin' )             => esc_html( implode( ', ', cr_post_terms( $id, 'resource_feature', 'name' ) ) ),
		__( 'Address', 'community-resources-plugin' )            => esc_html( get_post_meta( $id, '_cr_address', true ) ),
		__( 'Phone', 'community-resources-plugin' )              => $phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '',
		__( 'Email', 'community-resources-plugin' )              => $email ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : '',
		__( 'Website', 'community-resources-plugin' )            => $website ? '<a href="' . esc_url( $website ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?|/$#', '', $website ) ) . '</a>' : '',
		__( 'Hours', 'community-resources-plugin' )              => nl2br( esc_html( get_post_meta( $id, '_cr_hours', true ) ) ),
		__( 'Items', 'community-resources-plugin' )              => esc_html( implode( ', ', cr_post_terms( $id, 'resource_category', 'name' ) ) ),
		__( 'Not accepted', 'community-resources-plugin' )       => esc_html( get_post_meta( $id, '_cr_not_accepted', true ) ),
	);

	$html = '<dl class="cr-details">';
	foreach ( $rows as $label => $value ) {
		if ( '' !== $value ) {
			$html .= '<dt>' . esc_html( $label ) . '</dt><dd>' . $value . '</dd>';
		}
	}
	$html .= '</dl>';

	$note = get_post_meta( $id, '_cr_check_note', true );
	if ( $note ) {
		$html .= '<p class="cr-flag"><b>' . esc_html__( 'Check:', 'community-resources-plugin' ) . '</b> ' . esc_html( $note ) . '</p>';
	}

	return $content . $html;
}
add_filter( 'the_content', 'cr_single_details' );
