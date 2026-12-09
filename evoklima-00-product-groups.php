<?php
/**
 * Plugin Name: Evoklima – Gruppi prodotto 00_
 * Description: Raggruppa le varianti Danea per prodotto padre in ricerca, catalogo e scheda prodotto WooCommerce.
 * Version: 1.3.5
 * Author: Evoklima
 * Requires Plugins: woocommerce
 * Text Domain: evoklima-00-groups
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/packaging.php';
require_once __DIR__ . '/packaging-admin.php';

final class Evoklima_00_Product_Groups {
	private const PACKAGING_NONCE_ACTION = 'woocommerce_ek00_change_packaging';
	private static $catalog = null;
	private static $single_table_rendered = false;

	public static function init() {
		Evoklima_Packaging::init();
		if ( is_admin() ) {
			Evoklima_Packaging_Admin::init();
		}
		add_action( 'pre_get_posts', array( __CLASS__, 'mark_product_query' ), 30 );
		add_filter( 'woodmart_ajax_search_args', array( __CLASS__, 'mark_ajax_search' ), 10, 2 );
		add_filter( 'posts_search', array( __CLASS__, 'extend_search_by_sku' ), 20, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'group_product_results' ), 100, 2 );
		add_filter( 'woocommerce_redirect_single_search_result', array( __CLASS__, 'keep_group_search_results' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_grouped_product' ) );
		add_filter( 'wc_get_template_part', array( __CLASS__, 'search_group_template' ), 10, 3 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'remove_parent_add_to_cart' ), 1 );
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'remove_parent_price' ), 1 );
		add_action( 'woodmart_after_product_content', array( __CLASS__, 'render_single_variants' ), 5 );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'render_single_variants' ), 5 );
		add_filter( 'woodmart_product_label_output', array( __CLASS__, 'group_stock_label' ), 20 );
		add_filter( 'woocommerce_get_stock_html', array( __CLASS__, 'hide_parent_stock_html' ), 10, 2 );
		add_filter( 'woocommerce_product_is_in_stock', array( __CLASS__, 'allow_group_stock_flag' ), 10, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( __CLASS__, 'allow_group_backorders' ), 10, 3 );
		add_filter( 'woocommerce_product_backorders_require_notification', array( __CLASS__, 'allow_group_stock_flag' ), 10, 2 );
		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'allow_backorders' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'allow_backorder_add_to_cart' ), 10, 3 );
		add_action( 'wc_ajax_ek00_group_cart', array( __CLASS__, 'send_group_cart' ) );
		add_action( 'wc_ajax_ek00_update_cart_packaging', array( __CLASS__, 'update_cart_packaging' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	private static function parent_code( $sku ) {
		$sku = trim( (string) $sku );
		if ( 0 === strpos( $sku, '00_' ) ) {
			return trim( substr( $sku, 3 ) );
		}
		if ( str_ends_with( $sku, '_00' ) ) {
			return trim( substr( $sku, 0, -3 ) );
		}
		return '';
	}

	private static function is_parent( $product ) {
		return $product instanceof WC_Product && '' !== self::parent_code( $product->get_sku() );
	}

	private static function normalized_title( $title ) {
		$title = html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$title = strtolower( remove_accents( $title ) );
		// Keep fractions such as 1/2 distinct from other sizes beginning with 1.
		$title = preg_replace( '~(?<=\d)\s*[/\\\\]\s*(?=\d)~', '/', $title );
		$title = preg_replace( '~(?<!\d)/|/(?!\d)~', ' ', $title );
		return trim( preg_replace( '~[^a-z0-9/]+~', ' ', $title ) );
	}

	/** Builds the same parent and variant relationships for every storefront entry point. */
	private static function catalog() {
		if ( null !== self::$catalog ) {
			return self::$catalog;
		}

		global $wpdb;
		$products = $wpdb->get_results(
			"SELECT p.ID, p.post_title, MAX(pm.meta_value) AS sku
			 FROM {$wpdb->posts} p
			 JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sku'
			 WHERE p.post_type = 'product' AND p.post_status = 'publish' AND p.post_password = ''
			 GROUP BY p.ID ORDER BY p.ID"
		);
		$by_title = array();
		$parents = array();
		$variants = array();
		foreach ( $products as $product ) {
			$code = self::parent_code( $product->sku );
			if ( '' !== $code ) {
				$parents[ $product->ID ] = $product;
				$by_title[ self::normalized_title( $product->post_title ) ][] = (int) $product->ID;
			} elseif ( '' !== trim( $product->sku ) ) {
				$variants[] = $product;
			}
		}

		$catalog = array( 'parents' => $parents, 'parent_by_child' => array(), 'variants' => array(), 'variant_ids' => array(), 'visibility' => array(), 'family_titles' => array() );
		$tags = array();
		$categories = array();
		$category_keys = array();
		$product_types = array();
		$term_rows = $wpdb->get_results(
			"SELECT p.ID, tt.taxonomy, tt.parent, t.term_id, t.name, t.slug
			 FROM {$wpdb->posts} p
			 JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
			 JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			 JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			 WHERE p.post_type = 'product' AND p.post_status = 'publish'
			   AND tt.taxonomy IN ('product_tag', 'product_visibility', 'product_cat', 'product_type')
			 ORDER BY t.name, t.term_id"
		);
		foreach ( $term_rows as $row ) {
			if ( 'product_tag' === $row->taxonomy ) {
				$tags[ $row->ID ][] = strtoupper( $row->name );
			} elseif ( 'product_visibility' === $row->taxonomy ) {
				$catalog['visibility'][ $row->ID ][ $row->name ] = true;
			} elseif ( 'product_cat' === $row->taxonomy ) {
				if ( ! isset( $category_keys[ $row->term_id ] ) ) {
					// Imported aliases can use the same category words in a different order.
					$words = explode( '-', $row->slug );
					sort( $words, SORT_STRING );
					$category_keys[ $row->term_id ] = $row->parent . '/' . implode( '-', $words );
				}
				$category = $category_keys[ $row->term_id ];
				$categories[ $row->ID ][ $category ] = $category;
			} else {
				$product_types[ $row->ID ] = $row->name;
			}
		}

		$tag_prefixes = array();
		foreach ( $parents as $id => $parent ) {
			$code = strtoupper( preg_replace( '/[^a-z0-9]/i', '', self::parent_code( $parent->sku ) ) );
			$prefixes = $code ? array( 'FI_' . $code . '_' ) : array();
			foreach ( $tags[ $id ] ?? array() as $tag ) {
				if ( str_starts_with( $tag, 'FI_' ) ) {
					$prefixes[] = $tag;
				}
			}
			foreach ( $prefixes as $prefix ) {
				$tag_prefixes[ $prefix ][ $id ] = (int) $id;
			}
		}

		$promotions = function_exists( 'dpm_promo_product_ids' ) ? array_flip( array_map( 'absint', (array) dpm_promo_product_ids() ) ) : array();
		$unassigned = array();
		foreach ( $variants as $variant ) {
			if ( isset( $promotions[ $variant->ID ] ) ) {
				continue;
			}
			$product_tags = $tags[ $variant->ID ] ?? array();
			$parent_id = self::match_parent( $variant, $by_title, $parents, $product_tags, $tag_prefixes );
			$variant->tag_name = $product_tags[0] ?? '';
			if ( ! $parent_id ) {
				if ( null === $parent_id && isset( $categories[ $variant->ID ] ) && 'simple' === ( $product_types[ $variant->ID ] ?? 'simple' ) ) {
					$unassigned[] = $variant;
				}
				continue;
			}
			$catalog['parent_by_child'][ $variant->ID ] = $parent_id;
			// Danea can leave several published copies of the same SKU. Keep the latest ID in the table.
			$catalog['variants'][ $parent_id ][ strtoupper( trim( $variant->sku ) ) ] = $variant;
		}
		self::add_title_groups( $catalog, $unassigned, $categories );

		foreach ( $catalog['variants'] as &$rows ) {
			$rows = array_values( $rows );
			foreach ( $rows as $row ) {
				$catalog['variant_ids'][ $row->ID ] = true;
			}
			usort( $rows, static function ( $left, $right ) {
				return strnatcasecmp( $left->tag_name, $right->tag_name )
					?: strnatcasecmp( $left->post_title, $right->post_title )
					?: strnatcasecmp( $left->sku, $right->sku );
			} );
		}
		unset( $rows );

		return self::$catalog = $catalog;
	}

	private static function match_parent( $variant, $by_title, $parents, $tags, $tag_prefixes ) {
		$title = self::normalized_title( $variant->post_title );
		$key = $title;
		// Match whole words and prefer the most specific parent, retaining measurements in its title.
		while ( '' !== $key && ! isset( $by_title[ $key ] ) ) {
			$last_space = strrpos( $key, ' ' );
			$key = false === $last_space ? '' : substr( $key, 0, $last_space );
		}
		$candidates = $by_title[ $key ] ?? array();
		if ( 1 === count( $candidates ) ) {
			return reset( $candidates );
		}

		$tag_matches = array();
		foreach ( $tags as $tag ) {
			foreach ( $tag_prefixes as $prefix => $ids ) {
				if ( $tag === $prefix || str_starts_with( $tag, rtrim( $prefix, '_' ) . '_' ) ) {
					$tag_matches += $ids;
				}
			}
		}
		if ( $candidates ) {
			$tag_matches = array_intersect( $tag_matches, $candidates );
		}
		if ( 1 === count( $tag_matches ) ) {
			return reset( $tag_matches );
		}

		// Danea uses DX and SX to distinguish right and left parents with identical titles.
		if ( $candidates && preg_match( '/\b(dx|sx)$/i', $title, $side ) ) {
			$matches = array_filter( $candidates, static function ( $id ) use ( $parents, $side ) {
				return str_ends_with( strtoupper( self::parent_code( $parents[ $id ]->sku ) ), strtoupper( $side[1] ) );
			} );
			if ( 1 === count( $matches ) ) {
				return reset( $matches );
			}
		}

		return $candidates || $tag_matches ? 0 : null;
	}

	/** Keeps existing title-based families when Danea has no designated parent. */
	private static function add_title_groups( &$catalog, $products, $categories ) {
		$families = array();
		foreach ( $products as $product ) {
			$base = self::variant_base_title( $product );
			$title_key = self::normalized_title( $base );
			if ( ! str_contains( $title_key, ' ' ) ) {
				continue;
			}
			$category_key = $categories[ $product->ID ];
			sort( $category_key, SORT_STRING );
			$key = implode( ',', $category_key ) . ':' . $title_key;
			$families[ $key ][] = array( 'product' => $product, 'title' => $base );
		}

		$hide_out_of_stock = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );
		foreach ( $families as $family ) {
			$variants = array();
			$representative = null;
			foreach ( $family as $member ) {
				$product = $member['product'];
				$variants[ strtoupper( trim( $product->sku ) ) ] = $product;
				$visibility = $catalog['visibility'][ $product->ID ] ?? array();
				if ( isset( $visibility['exclude-from-search'] ) || isset( $visibility['exclude-from-catalog'] ) || ( $hide_out_of_stock && isset( $visibility['outofstock'] ) ) ) {
					continue;
				}
				$uses_base_title = $product->post_title === $member['title'];
				if ( ! $representative || ( $uses_base_title && $representative['product']->post_title !== $representative['title'] ) ) {
					$representative = $member;
				}
			}
			if ( count( $variants ) < 2 || ! $representative ) {
				continue;
			}

			$parent = $representative['product'];
			$variants[ strtoupper( trim( $parent->sku ) ) ] = $parent;
			$catalog['variants'][ $parent->ID ] = $variants;
			$catalog['family_titles'][ $parent->ID ] = $representative['title'];
			foreach ( $family as $member ) {
				$child = $member['product'];
				if ( $child->ID !== $parent->ID ) {
					$catalog['parent_by_child'][ $child->ID ] = (int) $parent->ID;
				}
			}
		}
	}

	private static function variant_base_title( $product ) {
		$title = trim( html_entity_decode( $product->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$sku = preg_replace( '/[^a-z0-9]/i', '', $product->sku );
		if ( preg_match( '/^(.*\S)(\s+)(\S+)$/u', $title, $parts ) && ( strlen( $parts[2] ) > 1 || preg_match( '/\d/', $sku ) ) && 0 === strcasecmp( $sku, preg_replace( '/[^a-z0-9]/i', '', $parts[3] ) ) ) {
			$title = $parts[1];
		}
		// Strip terminal dimensions only. Text such as "3 Pz", "MF" and "Ridotto" identifies a distinct family.
		$title = preg_replace( '~[ .]+(?:da\s+)?(?:\d+(?:[.,]\d+)?(?:\s*[/\\\\]\s*\d+)?\s*(?:["”″°]|(?:mm|cm|m)\b)\s*(?:[x×]\s*)?)+$~iu', '', $title );
		return rtrim( $title, ' .' );
	}

	public static function variants_for_parent( $parent ) {
		if ( ! $parent instanceof WC_Product ) {
			return array();
		}
		$rows = self::catalog()['variants'][ $parent->get_id() ] ?? array();
		_prime_post_caches( array_column( $rows, 'ID' ), false, true );
		return $rows;
	}

	public static function mark_product_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_search() && ( array( 'product' ) === (array) $query->get( 'post_type' ) || 'product_query' === $query->get( 'wc_query' ) ) ) {
			$query->set( 'ek00_product_query', 'search' );
			$term = isset( $_GET['s'] ) && is_string( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : $query->get( 's' );
			$query->set( 'ek00_search_term', $term );
		} elseif ( ! $query->is_search() && ( 'product_query' === $query->get( 'wc_query' ) || $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
			$query->set( 'ek00_product_query', 'catalog' );
		}
	}

	public static function mark_ajax_search( $args, $post_type ) {
		if ( 'product' === $post_type && ! empty( $args['s'] ) ) {
			$args['ek00_product_query'] = 'search';
			$args['ek00_search_term'] = wp_unslash( $args['s'] );
		}
		return $args;
	}

	public static function extend_search_by_sku( $search, $query ) {
		$term = trim( (string) $query->get( 'ek00_search_term' ) );
		if ( 'search' !== $query->get( 'ek00_product_query' ) || '' === $term ) {
			return $search;
		}

		global $wpdb;
		$sku_match = self::sku_match_sql( $term );
		if ( ! is_user_logged_in() ) {
			$sku_match = "({$wpdb->posts}.post_password = '' AND $sku_match)";
		}
		$search = preg_replace( '/^\s*AND\s*/i', '', $search );
		return ' AND (' . ( $search ? "($search) OR " : '' ) . $sku_match . ') ';
	}

	private static function sku_match_sql( $term, $exact = false ) {
		global $wpdb;
		$term = str_replace( '\\', '/', $term );
		$operator = $exact ? '=' : 'LIKE';
		$pattern = $exact ? $term : '%' . $wpdb->esc_like( $term ) . '%';
		return $wpdb->prepare(
			"EXISTS (SELECT 1 FROM {$wpdb->postmeta} ek00_sku
			 WHERE ek00_sku.post_id = {$wpdb->posts}.ID AND ek00_sku.meta_key = '_sku'
			 AND REPLACE(ek00_sku.meta_value, CHAR(92), '/') $operator %s)",
			$pattern
		);
	}

	public static function group_product_results( $clauses, $query ) {
		$context = $query->get( 'ek00_product_query' );
		if ( ! $context ) {
			return $clauses;
		}
		global $wpdb;
		$search_term = trim( (string) $query->get( 'ek00_search_term' ) );
		if ( 'search' === $context && '' !== $search_term ) {
			$exact_sku = self::sku_match_sql( $search_term, true );
			$exact_id = $wpdb->get_var(
				"SELECT {$wpdb->posts}.ID FROM {$wpdb->posts} {$clauses['join']}
				 WHERE 1=1 {$clauses['where']} AND $exact_sku LIMIT 1"
			);
			if ( $exact_id ) {
				$clauses['where'] .= " AND $exact_sku";
			}
		}

		$catalog = self::catalog();
		$mapping = $catalog['parent_by_child'];
		$visibility_term = 'search' === $context ? 'exclude-from-search' : 'exclude-from-catalog';
		$hide_out_of_stock = 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' );
		$excluded = array_flip( array_map( 'absint', (array) $query->get( 'post__not_in' ) ) );
		$mapping = array_filter( $mapping, static function ( $parent_id ) use ( $catalog, $visibility_term, $hide_out_of_stock, $excluded ) {
			$visibility = $catalog['visibility'][ $parent_id ] ?? array();
			return ! isset( $excluded[ $parent_id ] )
				&& ! isset( $visibility[ $visibility_term ] )
				&& ! ( $hide_out_of_stock && isset( $visibility['outofstock'] ) );
		} );
		if ( ! $mapping ) {
			return $clauses;
		}

		$children = implode( ',', array_keys( $mapping ) );
		// Resolve matching variants using the original filters, before the final query counts and paginates results.
		$matching_ids = $wpdb->get_col(
			"SELECT DISTINCT {$wpdb->posts}.ID FROM {$wpdb->posts} {$clauses['join']}
			 WHERE 1=1 {$clauses['where']} AND {$wpdb->posts}.ID IN ($children)"
		);
		if ( ! $matching_ids ) {
			return $clauses;
		}
		$parents = array_unique( array_intersect_key( $mapping, array_fill_keys( $matching_ids, true ) ) );
		$parent_ids = implode( ',', $parents );
		$child_ids = implode( ',', array_map( 'absint', $matching_ids ) );
		$clauses['where'] = " AND (
			(1=1 {$clauses['where']} AND {$wpdb->posts}.ID NOT IN ($child_ids))
			OR ({$wpdb->posts}.ID IN ($parent_ids) AND {$wpdb->posts}.post_type = 'product'
				AND {$wpdb->posts}.post_status = 'publish' AND {$wpdb->posts}.post_password = '')
		)";
		if ( empty( $clauses['groupby'] ) && ! empty( $clauses['join'] ) ) {
			$clauses['groupby'] = "{$wpdb->posts}.ID";
		}
		if ( ! empty( $clauses['orderby'] ) ) {
			$clauses['orderby'] .= ", {$wpdb->posts}.ID DESC";
		}
		return $clauses;
	}

	public static function keep_group_search_results( $redirect ) {
		global $wp_query;
		$result = $wp_query->posts[0] ?? null;
		if ( 'search' === $wp_query->get( 'ek00_product_query' ) && 1 === (int) $wp_query->found_posts && $result instanceof WP_Post ) {
			return empty( self::catalog()['variants'][ $result->ID ] ) ? $redirect : false;
		}
		return $redirect;
	}

	public static function redirect_grouped_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || is_preview() || ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) || isset( $_GET['add-to-cart'] ) ) {
			return;
		}
		$catalog = self::catalog();
		$parent_id = $catalog['parent_by_child'][ get_queried_object_id() ] ?? 0;
		$visibility = $catalog['visibility'][ $parent_id ] ?? array();
		if ( $parent_id && ! isset( $visibility['exclude-from-search'], $visibility['exclude-from-catalog'] ) ) {
			wp_safe_redirect( get_permalink( $parent_id ) );
			exit;
		}
	}

	public static function remove_parent_add_to_cart() {
		global $product;
		if ( self::is_parent( $product ) || self::variants_for_parent( $product ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
		}
	}

	public static function remove_parent_price() {
		global $product;
		if ( self::is_parent( $product ) || self::variants_for_parent( $product ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
		}
	}

	public static function hide_parent_stock_html( $html, $product ) {
		return self::is_parent( $product ) ? '' : $html;
	}

	private static function can_backorder_variant( $product ) {
		return $product instanceof WC_Product
			&& $product->is_type( 'simple' )
			&& 'publish' === $product->get_status()
			&& '' !== $product->get_price( 'edit' )
			&& isset( self::catalog()['variant_ids'][ $product->get_id() ] );
	}

	public static function allow_group_stock_flag( $flag, $product ) {
		return $flag || self::can_backorder_variant( $product );
	}

	public static function allow_group_backorders( $allowed, $product_id, $product ) {
		return $allowed || self::can_backorder_variant( $product );
	}

	public static function allow_backorders( $purchasable, $product ) {
		return $purchasable || ( $product && ! self::can_backorder_variant( $product ) && $product->backorders_allowed() );
	}

	public static function allow_backorder_add_to_cart( $passed, $product_id, $quantity ) {
		$product = wc_get_product( $product_id );
		if ( $product && ! self::can_backorder_variant( $product ) && $product->backorders_allowed() ) {
			wc_clear_notices();
			return true;
		}
		return $passed;
	}

	public static function render_single_variants() {
		global $product;
		if ( self::$single_table_rendered || ! $product instanceof WC_Product || get_queried_object_id() !== $product->get_id() ) {
			return;
		}
		$rows = self::variants_for_parent( $product );
		if ( ! $rows && ! self::is_parent( $product ) ) {
			return;
		}
		self::$single_table_rendered = true;
		$title = self::catalog()['family_titles'][ $product->get_id() ] ?? $product->get_name();
		echo '<div class="ek00-group ek00-single"><h3>' . esc_html( sprintf( 'Varianti di “%s”', $title ) ) . '</h3>';
		self::render_variant_table( $rows, $product->get_id() );
		echo '</div>';
	}

	public static function group_stock_label( $labels ) {
		global $product;
		if ( ! is_singular( 'product' ) || ! $product instanceof WC_Product || get_queried_object_id() !== $product->get_id() || $product->is_in_stock() ) {
			return $labels;
		}
		foreach ( self::variants_for_parent( $product ) as $row ) {
			$variant = wc_get_product( $row->ID );
			if ( $variant && $variant->is_in_stock() && $variant->is_purchasable() ) {
				return array_filter( $labels, static function ( $label ) {
					return ! str_contains( $label, 'out-of-stock product-label' );
				} );
			}
		}
		return $labels;
	}

	public static function search_group_template( $template, $slug, $name ) {
		if ( 'content' !== $slug || 'product' !== $name || 'search' !== get_query_var( 'ek00_product_query' ) || ! in_the_loop() || wc_get_loop_prop( 'is_shortcode' ) ) {
			return $template;
		}

		global $product;
		return self::variants_for_parent( $product ) && $product->is_visible() ? __DIR__ . '/search-group.php' : $template;
	}

	public static function render_search_group( $product ) {
		$url = $product->get_permalink();
		$title = self::catalog()['family_titles'][ $product->get_id() ] ?? $product->get_name();
		$rows = self::variants_for_parent( $product );
		$image_product = $product;
		if ( ! $product->get_image_id() ) {
			foreach ( $rows as $row ) {
				$variant = wc_get_product( $row->ID );
				if ( $variant && $variant->get_image_id() ) {
					$image_product = $variant;
					break;
				}
			}
		}
		echo '<div class="ek00-search-heading">';
		echo '<a class="ek00-search-image" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $title ) . '">' . $image_product->get_image( 'woocommerce_thumbnail' ) . '</a>';
		echo '<div><h2 class="ek00-parent-name"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a></h2>';
		if ( self::is_parent( $product ) ) {
			echo '<span class="ek00-family-code">' . esc_html( $product->get_sku() ) . '</span>';
		}
		echo '</div></div>';
		self::render_variant_table( $rows, $product->get_id() );
	}

	private static function cart_group_id( $item ) {
		$catalog = self::catalog();
		$parent_id = $catalog['parent_by_child'][ $item['product_id'] ] ?? $item['product_id'];
		return isset( $catalog['variants'][ $parent_id ] ) ? $parent_id : null;
	}

	public static function update_cart_packaging() {
		nocache_headers();
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_send_json_error( null, 405 );
		}
		$nonce = $_POST['nonce'] ?? '';
		$cart = WC()->cart;
		if ( ! $cart || ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), self::PACKAGING_NONCE_ACTION ) ) {
			wp_send_json_error( null, 403 );
		}

		$key = $_POST['key'] ?? null;
		$packaging = $_POST['packaging'] ?? null;
		$quantity = $_POST['quantity'] ?? null;
		$previous_quantity = $_POST['previous_quantity'] ?? null;
		if ( ! is_string( $key ) || ! is_string( $packaging ) || ! is_numeric( $quantity ) || ! is_finite( (float) $quantity ) || ! is_numeric( $previous_quantity ) || wc_stock_amount( $quantity ) <= 0 ) {
			wp_send_json_error( null, 400 );
		}
		$items = $cart->get_cart();
		if ( ! isset( $items[ $key ] ) || ! self::cart_group_id( $items[ $key ] ) || (float) $previous_quantity !== (float) $items[ $key ]['quantity'] ) {
			wp_send_json_error( array( 'message' => __( 'La riga è cambiata. Controlla il carrello e riprova.', 'evoklima-00-groups' ) ), 409 );
		}
		$result = Evoklima_Packaging::change_cart_packaging( $cart, $items, $key, Evoklima_Packaging::code( wp_unslash( $packaging ) ), wc_stock_amount( $quantity ) );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => wp_specialchars_decode( wp_strip_all_tags( $result->get_error_message() ), ENT_QUOTES ) ), 400 );
		}
		wp_send_json_success( $result );
	}

	public static function send_group_cart() {
		nocache_headers();
		$cart = WC()->cart;
		$items = $cart ? $cart->get_cart() : array();
		$groups = array();
		if ( $items ) {
			$quantity_limits = new Automattic\WooCommerce\StoreApi\Utilities\QuantityLimits();
			$include_tax = $cart->display_prices_including_tax();
			$decimals = wc_get_price_decimals();
			foreach ( $items as $key => $item ) {
				$product = $item['data'];
				$parent_id = self::cart_group_id( $item );
				if ( ! $parent_id ) {
					continue;
				}
				$subtotal = round( $item['line_subtotal'] + ( $include_tax ? $item['line_subtotal_tax'] : 0 ), $decimals );
				$groups[ $parent_id ]['total'] = ( $groups[ $parent_id ]['total'] ?? 0 ) + $subtotal;
				$groups[ $parent_id ]['items'][] = array(
					'key'              => $key,
					'sku'              => $product->get_sku() ?: $product->get_name(),
					'packaging'        => Evoklima_Packaging::cart_packaging_label( $item ) ?: __( 'Senza confezione', 'evoklima-00-groups' ),
					'packagingCode'    => $item[ Evoklima_Packaging::FIELD ] ?? '',
					'packagingOptions' => Evoklima_Packaging::cart_selector_options( $item ),
					'quantity'         => wc_stock_amount( $item['quantity'] ),
					'subtotal'         => wp_kses_post( wc_price( $subtotal ) ),
					'limits'           => $quantity_limits->get_cart_item_quantity_limits( $item ),
				);
			}
			foreach ( $groups as $parent_id => $group ) {
				$groups[ $parent_id ]['total'] = wp_kses_post( wc_price( $group['total'] ) );
			}
		}
		wp_send_json_success(
			array(
				'groups'     => $groups,
				'emptyTotal' => wp_kses_post( wc_price( 0 ) ),
				'nonces'     => $groups ? array(
					'cart'      => wp_create_nonce( 'wc_store_api' ),
					'rest'      => wp_create_nonce( 'wp_rest' ),
					'packaging' => wp_create_nonce( self::PACKAGING_NONCE_ACTION ),
				) : null,
			)
		);
	}

	private static function render_variant_table( $rows, $group_id ) {
		if ( ! $rows ) {
			echo '<p class="ek00-empty">Nessuna variante trovata.</p>';
			return;
		}
		?>
		<section class="ek00-cart-summary" data-cart-group="<?php echo esc_attr( $group_id ); ?>" <?php if ( is_singular( 'product' ) ) : ?>data-show-empty<?php endif; ?> aria-label="<?php esc_attr_e( 'Già nel carrello', 'evoklima-00-groups' ); ?>" hidden>
			<div class="ek00-cart-summary-heading">
				<strong><?php esc_html_e( 'Già nel carrello', 'evoklima-00-groups' ); ?></strong>
				<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Vai al carrello', 'evoklima-00-groups' ); ?></a>
			</div>
			<p class="ek00-cart-summary-message" aria-live="polite" hidden></p>
			<ul class="ek00-cart-summary-lines"></ul>
			<template>
				<li>
					<div class="ek00-cart-summary-item"><strong></strong><span></span></div>
					<form class="ek00-cart-summary-controls" novalidate>
						<fieldset>
							<label class="ek00-cart-packaging" hidden><?php esc_html_e( 'Confezione', 'evoklima-00-groups' ); ?> <select name="packaging" disabled></select></label>
							<label><?php esc_html_e( 'Qtà', 'evoklima-00-groups' ); ?> <input type="number" name="quantity" required></label>
							<button type="submit" class="ek00-cart-update"><?php esc_html_e( 'Aggiorna', 'evoklima-00-groups' ); ?></button>
							<button type="button" class="ek00-cart-remove"><?php esc_html_e( 'Rimuovi', 'evoklima-00-groups' ); ?></button>
						</fieldset>
					</form>
					<div class="ek00-cart-line-subtotal">
						<span><?php esc_html_e( 'Subtotale', 'evoklima-00-groups' ); ?></span>
						<strong class="ek00-cart-amount"></strong>
					</div>
				</li>
			</template>
			<p class="ek00-cart-group-total" aria-live="polite" aria-atomic="true" hidden>
				<strong><?php esc_html_e( 'Totale gruppo', 'evoklima-00-groups' ); ?></strong>
				<strong class="ek00-cart-amount"></strong>
			</p>
			<p class="ek00-cart-summary-feedback" role="status" hidden></p>
		</section>
		<div class="ek00-scroll" tabindex="0" role="region" aria-label="Varianti">
			<table class="ek00-variants-table">
				<thead><tr>
					<th scope="col">Cod.</th>
					<th scope="col" class="ek00-description">Descrizione</th>
					<th scope="col">Qtà da inserire</th>
					<th scope="col">Confezione</th>
					<th scope="col">Prezzo totale</th>
					<th scope="col"><span class="screen-reader-text">Carrello</span></th>
				</tr></thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<?php $child = wc_get_product( $row->ID ); ?>
						<?php if ( $child ) { self::render_variant_row( $child ); } ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private static function render_variant_row( $product ) {
		$form_id = wp_unique_id( 'ek00-cart-' );
		$purchasable = $product->is_purchasable() && $product->is_in_stock();
		$can_add = $purchasable && $product->is_type( 'simple' );
		$minimum = $product->get_min_purchase_quantity();
		$maximum = $product->get_max_purchase_quantity();
		$options = $can_add ? Evoklima_Packaging::options_for( $product ) : array();
		$on_backorder = $can_add && ( 'outofstock' === $product->get_stock_status() || $product->is_on_backorder( $minimum ) );
		$total = $can_add ? Evoklima_Packaging::total_html( $product, $minimum ) : '–';
		?>
		<tr class="ek00-variant-row">
			<th scope="row" class="ek00-sku"><?php echo esc_html( $product->get_sku() ); ?></th>
			<td class="ek00-description"><?php echo esc_html( $product->get_name() ); ?></td>
			<td>
				<?php if ( $can_add && ! $product->is_sold_individually() ) : ?>
					<span class="ek00-stepper">
						<button type="button" data-ek00-step="-1" aria-label="Diminuisci">−</button>
						<input type="number" name="quantity" form="<?php echo esc_attr( $form_id ); ?>" value="<?php echo esc_attr( $minimum ); ?>" min="<?php echo esc_attr( $minimum ); ?>" <?php if ( $maximum > 0 ) : ?>max="<?php echo esc_attr( $maximum ); ?>"<?php endif; ?> step="1" aria-label="Quantità" required>
						<button type="button" data-ek00-step="1" aria-label="Aumenta">+</button>
					</span>
				<?php else : ?>
					<?php echo esc_html( $can_add ? $minimum : '–' ); ?>
				<?php endif; ?>
			</td>
			<td class="ek00-confezione">
				<?php if ( $options ) : ?>
					<?php Evoklima_Packaging::render_selector( $options, $form_id . '-confezione', $form_id ); ?>
					<small class="ek00-confezione-description" aria-hidden="true"></small>
				<?php else : ?>
					<span aria-label="Nessuna confezione">–</span>
				<?php endif; ?>
			</td>
			<td><output class="ek00-price" aria-live="polite" aria-atomic="true"><?php echo wp_kses_post( $total ); ?></output></td>
			<td>
				<?php if ( $can_add ) : ?>
					<form method="post" id="<?php echo esc_attr( $form_id ); ?>" class="ek00-purchase-form">
						<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>">
						<input type="hidden" name="ek00_group_form" value="1">
						<?php wp_referer_field(); ?>
						<?php if ( $product->is_sold_individually() ) : ?>
							<input type="hidden" name="quantity" value="<?php echo esc_attr( $minimum ); ?>">
						<?php endif; ?>
						<button type="submit" class="ek00-add">Aggiungi</button>
					</form>
					<?php if ( $on_backorder ) : ?>
						<small class="ek00-backorder">Su ordinazione</small>
					<?php endif; ?>
				<?php elseif ( $purchasable ) : ?>
					<a class="ek00-add" href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"><?php echo esc_html( $product->add_to_cart_text() ); ?></a>
				<?php else : ?>
					<span class="ek00-unavailable">Non disponibile</span>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	public static function styles() {
		if ( is_singular( 'product' ) || 'search' === get_query_var( 'ek00_product_query' ) ) {
			wp_enqueue_style( 'evoklima-00-product-groups', plugins_url( 'groups.css', __FILE__ ), array(), '1.3.5' );
			wp_enqueue_script( 'ek00-variant-table', plugins_url( 'variant-table.js', __FILE__ ), array(), '1.3.5', true );
			wp_localize_script(
				'ek00-variant-table',
				'ek00VariantTable',
				array(
					'totalUrl'         => WC_AJAX::get_endpoint( 'ek00_packaging_total' ),
					'cartUrl'          => WC_AJAX::get_endpoint( 'ek00_group_cart' ),
					'cartUpdateUrl'    => wp_make_link_relative( rest_url( 'wc/store/v1/cart/update-item' ) ),
					'cartRemoveUrl'    => wp_make_link_relative( rest_url( 'wc/store/v1/cart/remove-item' ) ),
					'cartPackagingUrl' => WC_AJAX::get_endpoint( 'ek00_update_cart_packaging' ),
					'cartEmpty'        => __( 'Nessuna variante di questo gruppo nel carrello.', 'evoklima-00-groups' ),
					'cartUnavailable'  => __( 'Riepilogo del carrello non disponibile.', 'evoklima-00-groups' ),
					'cartUpdated'      => __( 'Quantità aggiornata.', 'evoklima-00-groups' ),
					'cartPackagingUpdated' => __( 'Confezione aggiornata.', 'evoklima-00-groups' ),
					'cartPackagingMerged'  => __( 'Confezione aggiornata. Le quantità della stessa confezione sono state unite.', 'evoklima-00-groups' ),
					'cartRemoved'      => __( 'Riga rimossa dal carrello.', 'evoklima-00-groups' ),
					'cartUpdateError'  => __( 'Impossibile aggiornare il carrello. Riprova.', 'evoklima-00-groups' ),
				)
			);
		}
	}

}

add_action( 'plugins_loaded', array( 'Evoklima_00_Product_Groups', 'init' ) );
