<?php
/**
 * Default taxonomy terms (from the Missoula directory) and term meta fields.
 *
 * Term meta:
 *  - resource_category: cr_keywords    Search words that map a visitor's query to this item type.
 *  - resource_feature:  cr_short_label Short badge text shown on listing cards.
 *
 * @package CommunityResources
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default terms per taxonomy: slug => [ name, meta value ].
 *
 * @return array
 */
function cr_default_terms() {
	return array(
		'resource_service'  => array(
			'donate'  => array( 'Donate', '' ),
			'shop'    => array( 'Shop', '' ),
			'recycle' => array( 'Recycle & dispose', '' ),
			'repair'  => array( 'Repair', '' ),
			'move'    => array( 'Haul & move', '' ),
		),
		'resource_category' => array(
			'furniture'   => array( 'Furniture', 'couch sofa chair table desk dresser bed mattress bookcase shelf cabinet recliner' ),
			'appliances'  => array( 'Appliances', 'fridge refrigerator freezer washer dryer stove range oven dishwasher microwave appliance' ),
			'building'    => array( 'Building materials', 'lumber wood door window cabinets tile sink toilet flooring drywall hardware remodel' ),
			'clothing'    => array( 'Clothing', 'clothes shirt pants coat jacket shoes dress jeans vintage boots' ),
			'kids'        => array( 'Kids & baby', 'baby kids children toys stroller crib car seat toddler' ),
			'home'        => array( 'Home goods & kitchen', 'dishes kitchen silverware utensils bedding linens towels pots pans household' ),
			'decor'       => array( 'Decor, Artwork & Lamps', 'decor lamp lamps lighting art artwork painting frame mirror vase rug' ),
			'holiday'     => array( 'Holiday decor', 'christmas tree ornaments holiday halloween decorations wreath' ),
			'books'       => array( 'Books', 'book books novel textbook' ),
			'sports'      => array( 'Sporting goods & bikes', 'bike bicycle ski snowboard camping outdoor gear fitness exercise treadmill weights' ),
			'art'         => array( 'Art supplies', 'paint craft yarn fabric art supplies' ),
			'tools'       => array( 'Tools & office', 'tools office supplies drill' ),
			'food'        => array( 'Food', 'food canned groceries pantry' ),
			'personal'    => array( 'Toiletries & cleaning', 'toiletries soap shampoo cleaning supplies diapers' ),
			'electronics' => array( 'Electronics & TVs', 'tv television computer laptop phone electronics monitor printer' ),
			'metal'       => array( 'Metal & scrap', 'metal scrap steel aluminum copper' ),
			'medical'     => array( 'Medical equipment', 'wheelchair walker crutches medical equipment cane' ),
			'compost'     => array( 'Yard waste & compost', 'compost yard leaves grass food scraps' ),
			'garden'      => array( 'Seeds & garden', 'seeds garden plants' ),
			'paper'       => array( 'Paper, cardboard & plastic', 'paper cardboard boxes plastic bottles cans newspaper recycling' ),
			'mattress'    => array( 'Mattresses', 'mattress mattresses boxspring bed' ),
			'music'       => array( 'Musical instruments', 'instrument instruments music guitar piano organ violin drum drums keyboard ukulele band' ),
		),
		'resource_feature'  => array(
			'tax-deductible' => array( 'Tax-deductible receipt', 'Tax-deductible' ),
			'pickup'         => array( 'Donation pickup', 'Free pickup' ),
			'delivery'       => array( 'Delivery available', 'Delivery' ),
			'consignment'    => array( 'Consignment', 'Consignment' ),
			'buys-used'      => array( 'Buys used items', 'Buys items' ),
			'nonprofit'      => array( 'Nonprofit', 'Nonprofit' ),
		),
	);
}

/**
 * Term meta key per taxonomy: taxonomy => [ meta key, label, description ].
 *
 * @return array
 */
function cr_term_meta_fields() {
	return array(
		'resource_category' => array( 'cr_keywords', __( 'Search keywords', 'community-resources-plugin' ), __( 'Space-separated words that should match this item type in the directory search, e.g. “couch sofa recliner”.', 'community-resources-plugin' ) ),
		'resource_feature'  => array( 'cr_short_label', __( 'Short label', 'community-resources-plugin' ), __( 'Badge text shown on listing cards, e.g. “Free pickup”. Leave blank to use the name.', 'community-resources-plugin' ) ),
	);
}

/**
 * Create any default terms that don't exist yet. Existing terms are never overwritten.
 */
function cr_seed_terms() {
	$meta_fields = cr_term_meta_fields();
	foreach ( cr_default_terms() as $taxonomy => $terms ) {
		foreach ( $terms as $slug => $term ) {
			if ( term_exists( $slug, $taxonomy ) ) {
				continue;
			}
			$result = wp_insert_term( $term[0], $taxonomy, array( 'slug' => $slug ) );
			if ( ! is_wp_error( $result ) && isset( $meta_fields[ $taxonomy ] ) && '' !== $term[1] ) {
				update_term_meta( $result['term_id'], $meta_fields[ $taxonomy ][0], $term[1] );
			}
		}
	}
}

/**
 * Register term meta and hook the add/edit term screens.
 */
function cr_register_term_meta() {
	foreach ( cr_term_meta_fields() as $taxonomy => $field ) {
		register_term_meta(
			$taxonomy,
			$field[0],
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		add_action( "{$taxonomy}_add_form_fields", 'cr_term_add_field' );
		add_action( "{$taxonomy}_edit_form_fields", 'cr_term_edit_field' );
		add_action( "created_{$taxonomy}", 'cr_save_term_field' );
		add_action( "edited_{$taxonomy}", 'cr_save_term_field' );
	}
}
add_action( 'init', 'cr_register_term_meta' );

/**
 * Field on the "Add New" term form.
 *
 * @param string $taxonomy Taxonomy key.
 */
function cr_term_add_field( $taxonomy ) {
	$field = cr_term_meta_fields()[ $taxonomy ];
	?>
	<div class="form-field">
		<label for="<?php echo esc_attr( $field[0] ); ?>"><?php echo esc_html( $field[1] ); ?></label>
		<input type="text" id="<?php echo esc_attr( $field[0] ); ?>" name="<?php echo esc_attr( $field[0] ); ?>" value="" />
		<p><?php echo esc_html( $field[2] ); ?></p>
	</div>
	<?php
}

/**
 * Field on the "Edit" term form.
 *
 * @param WP_Term $term Term being edited.
 */
function cr_term_edit_field( $term ) {
	$field = cr_term_meta_fields()[ $term->taxonomy ];
	$value = get_term_meta( $term->term_id, $field[0], true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="<?php echo esc_attr( $field[0] ); ?>"><?php echo esc_html( $field[1] ); ?></label></th>
		<td>
			<input type="text" id="<?php echo esc_attr( $field[0] ); ?>" name="<?php echo esc_attr( $field[0] ); ?>" value="<?php echo esc_attr( $value ); ?>" />
			<p class="description"><?php echo esc_html( $field[2] ); ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Save the term meta field. Core verifies the add-tag / update-tag nonce before these hooks run.
 *
 * @param int $term_id Term ID.
 */
function cr_save_term_field( $term_id ) {
	$term = get_term( $term_id );
	if ( ! $term || is_wp_error( $term ) || ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	$fields = cr_term_meta_fields();
	if ( ! isset( $fields[ $term->taxonomy ] ) ) {
		return;
	}
	$key = $fields[ $term->taxonomy ][0];
	if ( isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_term_meta( $term_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
}
