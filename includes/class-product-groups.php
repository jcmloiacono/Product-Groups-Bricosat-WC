<?php
/** Danea product relationships, catalog, search, and backorders. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Evoklima_00_Product_Groups {
	private static $catalog = null;

	public static function init() {
		add_action( 'pre_get_posts', array( __CLASS__, 'mark_product_query' ), 30 );
		add_filter( 'woodmart_ajax_search_args', array( __CLASS__, 'mark_ajax_search' ), 10, 2 );
		add_filter( 'posts_search', array( __CLASS__, 'extend_search_by_sku' ), 20, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'group_product_results' ), 100, 2 );
		add_filter( 'woocommerce_redirect_single_search_result', array( __CLASS__, 'keep_group_search_results' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_grouped_product' ) );
		foreach ( array( 'woocommerce_product_get_', 'woocommerce_product_variation_get_' ) as $prefix ) {
			add_filter( $prefix . 'backorders', array( __CLASS__, 'backorder_mode' ), 10, 2 );
			add_filter( $prefix . 'stock_status', array( __CLASS__, 'orderable_stock_status' ), 10, 2 );
		}
		add_action( 'woocommerce_before_product_object_save', array( __CLASS__, 'persist_backorder_policy' ), 20 );
		add_filter( 'woocommerce_product_is_in_stock', array( __CLASS__, 'allow_out_of_stock_purchase' ), 10, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( __CLASS__, 'allow_backorders' ), 10, 3 );
		add_filter( 'woocommerce_product_backorders_require_notification', array( __CLASS__, 'notify_backorders' ), 10, 2 );
		add_filter( 'woocommerce_get_availability', array( __CLASS__, 'show_backorder_availability' ), 10, 2 );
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

	public static function is_parent( $product ) {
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

	public static function title_for( $product ) {
		return self::catalog()['family_titles'][ $product->get_id() ] ?? $product->get_name();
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

	private static function can_backorder( $product ) {
		if ( ! $product instanceof WC_Product || 'publish' !== $product->get_status() || self::is_parent( $product ) ) {
			return false;
		}

		// WooCommerce validates the selected variation and its price separately.
		$has_price = '' !== $product->get_price( 'edit' ) || '' !== $product->get_regular_price( 'edit' );
		return $product->is_type( 'variable' )
			|| ( $product->is_type( array( 'simple', 'variation' ) ) && $has_price );
	}

	public static function backorder_mode( $mode, $product ) {
		return self::can_backorder( $product ) ? 'notify' : $mode;
	}

	public static function orderable_stock_status( $status, $product ) {
		return 'outofstock' === $status && self::can_backorder( $product ) ? 'onbackorder' : $status;
	}

	public static function persist_backorder_policy( $product ) {
		if ( ! self::can_backorder( $product ) ) {
			return;
		}

		// Danea uses the WooCommerce product save API. Persist the policy during
		// that same save, including when a previously available product runs out.
		if ( $product->get_manage_stock( 'edit' ) ) {
			$product->set_backorders( 'notify' );
		}
		if ( 'outofstock' === $product->get_stock_status( 'edit' ) ) {
			$product->set_stock_status( 'onbackorder' );
		}
	}

	public static function allow_out_of_stock_purchase( $in_stock, $product ) {
		return $in_stock || ( 'outofstock' === $product->get_stock_status( 'edit' ) && self::can_backorder( $product ) );
	}

	public static function allow_backorders( $allowed, $product_id, $product ) {
		return $allowed || self::can_backorder( $product );
	}

	public static function notify_backorders( $notify, $product ) {
		return $notify || self::can_backorder( $product );
	}

	public static function show_backorder_availability( $availability, $product ) {
		if ( 'outofstock' === $product->get_stock_status( 'edit' ) && self::can_backorder( $product ) ) {
			$availability['availability'] = __( 'Available on backorder', 'woocommerce' );
			$availability['class'] = 'available-on-backorder';
		}
		return $availability;
	}

	public static function cart_group_id( $product_id ) {
		$catalog = self::catalog();
		$parent_id = $catalog['parent_by_child'][ $product_id ] ?? $product_id;
		return isset( $catalog['variants'][ $parent_id ] ) ? $parent_id : null;
	}
}
