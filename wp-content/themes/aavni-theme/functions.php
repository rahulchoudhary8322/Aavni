<?php
/**
 * AAVNI Luxury Fashion Theme Functions
 *
 * @package AAVNI
 */

if (!defined('ABSPATH')) {
    exit;
}

// 1. Theme Setup & WooCommerce Support
function aavni_theme_setup() {
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-lightbox');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');

    register_nav_menus(array(
        'aavni-primary' => __('AAVNI Primary Navigation', 'aavni'),
        'aavni-footer-collections' => __('AAVNI Footer Collections', 'aavni'),
        'aavni-footer-policies' => __('AAVNI Footer Policies', 'aavni'),
    ));
}
add_action('after_setup_theme', 'aavni_theme_setup');

// 2. Enqueue Styles & Scripts
function aavni_enqueue_assets() {
    // Parent theme style
    wp_enqueue_style('astra-parent-style', get_template_directory_uri() . '/style.css');

    // Google Fonts: Urbanist & Playfair Display
    wp_enqueue_style('aavni-google-fonts', 'https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Urbanist:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap', array(), null);

    // Custom Luxury Design System
    wp_enqueue_style('aavni-custom-css', get_stylesheet_directory_uri() . '/assets/css/aavni-custom.css', array('astra-parent-style'), filemtime(get_stylesheet_directory() . '/assets/css/aavni-custom.css'));

    // Custom Interactive Scripts
    wp_enqueue_script('aavni-scripts', get_stylesheet_directory_uri() . '/assets/js/aavni-scripts.js', array('jquery'), filemtime(get_stylesheet_directory() . '/assets/js/aavni-scripts.js'), true);

    // Pass AJAX parameters
    wp_localize_script('aavni-scripts', 'aavni_params', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'cart_url' => wc_get_cart_url(),
        'checkout_url' => wc_get_checkout_url(),
    ));

    // Admin Portal Assets
    if (is_page('admin-portal') || is_page_template('page-admin-portal.php') || (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], 'admin-portal') !== false)) {
        wp_enqueue_media();
        wp_enqueue_style(
            'aavni-admin-css',
            get_stylesheet_directory_uri() . '/assets/css/aavni-admin.css',
            array('aavni-google-fonts'),
            filemtime(get_stylesheet_directory() . '/assets/css/aavni-admin.css')
        );
        wp_enqueue_script(
            'aavni-admin-js',
            get_stylesheet_directory_uri() . '/assets/js/aavni-admin.js',
            array('jquery'),
            filemtime(get_stylesheet_directory() . '/assets/js/aavni-admin.js'),
            true
        );
        wp_localize_script('aavni-admin-js', 'aavniAdminParams', array(
            'ajax_url'        => admin_url('admin-ajax.php'),
            'stock_nonce'     => wp_create_nonce('aavni_admin_quick_stock'),
            'milestone_nonce' => wp_create_nonce('aavni_quick_milestone_advance'),
        ));
    }
}
add_action('wp_enqueue_scripts', 'aavni_enqueue_assets', 20);

// 3. WooCommerce Dynamic AJAX Cart Fragments
function aavni_cart_fragments($fragments) {
    ob_start();
    ?>
    <span class="aavni-badge-count aavni-cart-count">
        <?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
    </span>
    <?php
    $fragments['span.aavni-cart-count'] = ob_get_clean();

    ob_start();
    ?>
    <div class="aavni-cart-drawer-body" id="aavniCartDrawerBody">
        <?php if (WC()->cart && !WC()->cart->is_empty()) : ?>
            <ul class="aavni-drawer-items" style="list-style: none; padding: 0; margin: 0;">
                <?php
                foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) :
                    $_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
                    $product_id = apply_filters('woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key);

                    if ($_product && $_product->exists() && $cart_item['quantity'] > 0) :
                        $product_permalink = apply_filters('woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
                ?>
                        <li style="display: flex; gap: 14px; margin-bottom: 18px; padding-bottom: 18px; border-bottom: 1px solid var(--aavni-border-light);">
                            <div style="width: 64px; height: 80px; flex-shrink: 0; border-radius: 4px; overflow: hidden; background: #f5f5f5;">
                                <?php echo $_product->get_image(array(64, 80)); ?>
                            </div>
                            <div style="flex-grow: 1;">
                                <h4 style="font-size: 14px; margin: 0 0 4px 0;">
                                    <a href="<?php echo esc_url($product_permalink); ?>"><?php echo wp_kses_post($_product->get_name()); ?></a>
                                </h4>
                                <?php if (!empty($cart_item['aavni_selected_size'])) : ?>
                                    <div style="font-size: 12px; color: var(--aavni-terracotta); font-weight: 600; margin-bottom: 4px;">
                                        Size: <?php echo esc_html($cart_item['aavni_selected_size']); ?>
                                    </div>
                                <?php else : ?>
                                    <?php $item_data_html = wc_get_formatted_cart_item_data($cart_item, true); ?>
                                    <?php if (!empty($item_data_html)) : ?>
                                        <div style="font-size: 12px; color: var(--aavni-text-muted); margin-bottom: 4px;"><?php echo wp_kses_post($item_data_html); ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <div style="font-size: 13px; color: var(--aavni-text-muted);">
                                    <?php echo esc_html($cart_item['quantity']); ?> &times; <?php echo WC()->cart->get_product_price($_product); ?>
                                </div>
                            </div>
                            <div>
                                <?php
                                echo apply_filters(
                                    'woocommerce_cart_item_remove_link',
                                    sprintf(
                                        '<a href="%s" class="remove" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" style="color: var(--aavni-text-subtle);">&times;</a>',
                                        esc_url(wc_get_cart_remove_url($cart_item_key)),
                                        esc_html__('Remove this item', 'aavni'),
                                        esc_attr($product_id),
                                        esc_attr($cart_item_key)
                                    ),
                                    $cart_item_key
                                );
                                ?>
                            </div>
                        </li>
                <?php
                    endif;
                endforeach;
                ?>
            </ul>
        <?php else : ?>
            <div style="text-align: center; padding: 48px 0;">
                <p style="color: var(--aavni-text-muted); font-size: 15px; margin-bottom: 20px;">Your shopping bag is currently empty.</p>
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" class="aavni-btn aavni-btn-primary" style="padding: 10px 24px; font-size: 12px;">Discover Collections</a>
            </div>
        <?php endif; ?>
    </div>
    <?php
    $fragments['div#aavniCartDrawerBody'] = ob_get_clean();

    return $fragments;
}
add_filter('woocommerce_add_to_cart_fragments', 'aavni_cart_fragments');

// 4. Helper Function: Get Brand Assets
function aavni_get_logo_url() {
    $upload_dir = wp_upload_dir();
    $logo_path = $upload_dir['baseurl'] . '/aavni/aavni-logo.png';
    return $logo_path;
}

function aavni_get_hero_banner_url() {
    $upload_dir = wp_upload_dir();
    $banner_path = $upload_dir['baseurl'] . '/aavni/aavni-hero-banner.png';
    return $banner_path;
}

// 5. Change currency symbol or formatting if needed
add_filter('woocommerce_currency_symbol', function ($currency_symbol, $currency) {
    if ($currency === 'INR') {
        $currency_symbol = '₹';
    }
    return $currency_symbol;
}, 10, 2);

// 6. Disable Astra default header & footer on custom AAVNI pages if desired
// (We provide custom complete header & footer template hooks)

// 7. Load AAVNI WooCommerce Rich Enhancements
require_once get_stylesheet_directory() . '/inc/aavni-woocommerce-enhancements.php';

// 8. Load AAVNI Google Authentication & 1-Click Login System
require_once get_stylesheet_directory() . '/inc/aavni-google-auth.php';

// 9. Load AAVNI Intelligent Product Search System
require_once get_stylesheet_directory() . '/inc/aavni-search-enhancements.php';

// 10. Load AAVNI Indian Payment Gateway & Checkout Enhancements
require_once get_stylesheet_directory() . '/inc/aavni-payment-enhancements.php';

// 11. Load AAVNI Complete Customer Panel System
require_once get_stylesheet_directory() . '/inc/aavni-customer-panel.php';

// 12. Load AAVNI E-Commerce Admin Panel System
require_once get_stylesheet_directory() . '/inc/admin/aavni-admin-core.php';

// 13. Format Raw / Keyword-Stuffed Titles into Clean Editorial Luxury Titles
function aavni_format_card_title($title, $id = null) {
    if (strpos($title, '|') !== false) {
        $parts = array_filter(array_map('trim', explode('|', $title)));
        if (!empty($parts)) {
            if (count($parts) >= 2) {
                $formatted = $parts[0] . ' &bull; ' . $parts[1];
            } else {
                $formatted = $parts[0];
            }
            $formatted = preg_replace('/\s*&bull;\s*Size-[A-Za-z0-9]+/i', '', $formatted);
            $formatted = preg_replace('/\|\s*Size-[A-Za-z0-9]+/i', '', $formatted);
            $formatted = preg_replace('/\|\s*Combo\s+of\s+\d+/i', '', $formatted);
            $formatted = trim($formatted, " \t\n\r\0\x0B-|•");
            return $formatted;
        }
    }
    return $title;
}

add_filter('woocommerce_product_loop_title_html', function($html, $product) {
    $title = $product ? $product->get_name() : '';
    $clean_title = aavni_format_card_title($title);
    return '<h2 class="' . esc_attr( apply_filters( 'woocommerce_product_loop_title_classes', 'woocommerce-loop-product__title' ) ) . '">' . esc_html($clean_title) . '</h2>';
}, 10, 2);

/**
 * 14. Security Hardening (SEC-001): Restrict REST API User Enumeration
 * Prevent unauthenticated public visitors from harvesting administrator and author usernames via /wp-json/wp/v2/users.
 * Authenticated administrators retain full access for admin dashboards and Gutenberg editor.
 */
add_filter('rest_pre_dispatch', function($result, $server, $request) {
    $route = untrailingslashit($request->get_route());
    if ($route === '/wp/v2/users' || preg_match('#^/wp/v2/users/\d+$#', $route)) {
        if (!current_user_can('list_users')) {
            return new WP_Error(
                'rest_user_cannot_view',
                __('Sorry, you are not allowed to view users.', 'aavni'),
                array('status' => rest_authorization_required_code())
            );
        }
    }
    return $result;
}, 10, 3);

/* ==========================================================================
 * AAVNI SIZE VARIATIONS — added 2026-12-02
 * Adds S/M/L/XL/XXL size support to the AAVNI Admin Portal (Catalog & Products)
 * and to the storefront. Self-contained: remove this whole block to undo.
 * Never deletes data: sizes that are unticked are hidden (set to private).
 * ========================================================================== */
if ( ! function_exists( 'aavni_sv_get_size_terms' ) ) {

	/** Size codes in display order. */
	function aavni_sv_size_order() {
		return array( 'S', 'M', 'L', 'XL', 'XXL' );
	}

	/** Category slugs where sizes are switched on by default in Quick Add. */
	function aavni_sv_clothing_cat_slugs() {
		return array( 'long-kurti', 'short-kurti', 'tops', 'nighty', 'cort-set' );
	}

	/** Existing global pa_size terms, keyed by size code (S, M, ...) in display order. */
	function aavni_sv_get_size_terms() {
		if ( ! taxonomy_exists( 'pa_size' ) ) {
			return array();
		}
		$terms = get_terms( array( 'taxonomy' => 'pa_size', 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return array();
		}
		$by_code = array();
		foreach ( $terms as $t ) {
			$code             = strtoupper( trim( preg_replace( '/\s*\(.*$/u', '', $t->name ) ) );
			$by_code[ $code ] = $t;
		}
		$sorted = array();
		foreach ( aavni_sv_size_order() as $code ) {
			if ( isset( $by_code[ $code ] ) ) {
				$sorted[ $code ] = $by_code[ $code ];
			}
		}
		return $sorted;
	}

	/** Variation IDs (published + hidden) of a product, keyed by pa_size slug. */
	function aavni_sv_get_variation_map( $product_id ) {
		$ids = get_posts(
			array(
				'post_parent' => (int) $product_id,
				'post_type'   => 'product_variation',
				'post_status' => array( 'publish', 'private' ),
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		$map = array();
		foreach ( $ids as $vid ) {
			$slug = get_post_meta( $vid, 'attribute_pa_size', true );
			if ( $slug ) {
				$map[ $slug ] = (int) $vid;
			}
		}
		return $map;
	}

	/**
	 * Runs inside the portal's own save (after its nonce + capability checks have passed).
	 */
	function aavni_sv_maybe_save( $product_id ) {
		static $running = false;
		if ( $running ) {
			return;
		}
		$action = isset( $_POST['aavni_action'] ) ? sanitize_key( wp_unslash( $_POST['aavni_action'] ) ) : '';
		if ( ! in_array( $action, array( 'quick_add_product', 'edit_product' ), true ) ) {
			return;
		}
		if ( empty( $_POST['aavni_sizes_enabled'] ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$nonce = isset( $_POST['aavni_sizes_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['aavni_sizes_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'aavni_sizes_save' ) ) {
			return;
		}
		if ( 'edit_product' === $action && absint( isset( $_POST['product_id'] ) ? $_POST['product_id'] : 0 ) !== (int) $product_id ) {
			return;
		}
		if ( 'product' !== get_post_type( $product_id ) ) {
			return;
		}
		$running = true;
		try {
			aavni_sv_apply_sizes( (int) $product_id );
		} finally {
			$running = false;
		}
	}
	add_action( 'woocommerce_new_product', 'aavni_sv_maybe_save', 20, 1 );
	add_action( 'woocommerce_update_product', 'aavni_sv_maybe_save', 20, 1 );

	/** Creates / updates one variation per ticked size. */
	function aavni_sv_apply_sizes( $product_id ) {
		$terms   = aavni_sv_get_size_terms();
		$attr_id = function_exists( 'wc_attribute_taxonomy_id_by_name' ) ? wc_attribute_taxonomy_id_by_name( 'pa_size' ) : 0;
		if ( empty( $terms ) || ! $attr_id ) {
			return;
		}

		$posted   = ( isset( $_POST['aavni_size'] ) && is_array( $_POST['aavni_size'] ) ) ? wp_unslash( $_POST['aavni_size'] ) : array();
		$selected = array();
		foreach ( $terms as $code => $term ) {
			if ( isset( $posted[ $code ] ) && is_array( $posted[ $code ] ) && ! empty( $posted[ $code ]['on'] ) ) {
				$selected[ $code ] = $posted[ $code ];
			}
		}
		if ( empty( $selected ) ) {
			return; // Nothing ticked: leave the product exactly as the portal saved it.
		}

		$base_reg  = wc_format_decimal( sanitize_text_field( wp_unslash( isset( $_POST['regular_price'] ) ? $_POST['regular_price'] : '' ) ) );
		$base_sale = wc_format_decimal( sanitize_text_field( wp_unslash( isset( $_POST['sale_price'] ) ? $_POST['sale_price'] : '' ) ) );

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		if ( ! $product->is_type( 'variable' ) ) {
			wp_set_object_terms( $product_id, 'variable', 'product_type' );
			clean_post_cache( $product_id );
			wc_delete_product_transients( $product_id );
			$product = new WC_Product_Variable( $product_id );
		}
		$parent_sku = $product->get_sku( 'edit' );

		// Parent: Size attribute used for variations; stock is tracked per size, not on the parent.
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $attr_id );
		$attribute->set_name( 'pa_size' );
		$term_ids = array();
		foreach ( array_keys( $selected ) as $code ) {
			$term_ids[] = (int) $terms[ $code ]->term_id;
		}
		$attribute->set_options( $term_ids );
		$attribute->set_position( 0 );
		$attribute->set_visible( true );
		$attribute->set_variation( true );
		$attributes            = $product->get_attributes( 'edit' );
		$attributes['pa_size'] = $attribute;
		$product->set_attributes( $attributes );
		$product->set_manage_stock( false );
		$product->save();
		wp_set_object_terms( $product_id, $term_ids, 'pa_size' );

		$existing = aavni_sv_get_variation_map( $product_id );

		foreach ( $terms as $code => $term ) {
			$vid = isset( $existing[ $term->slug ] ) ? $existing[ $term->slug ] : 0;

			if ( ! isset( $selected[ $code ] ) ) {
				// Unticked: hide it (never delete), so stock/SKU history is kept.
				if ( $vid ) {
					$old = wc_get_product( $vid );
					if ( $old && 'private' !== $old->get_status() ) {
						$old->set_status( 'private' );
						$old->save();
					}
				}
				continue;
			}

			$row       = $selected[ $code ];
			$variation = $vid ? wc_get_product( $vid ) : null;
			if ( ! $variation || ! $variation->is_type( 'variation' ) ) {
				$variation = new WC_Product_Variation();
				$variation->set_parent_id( $product_id );
			}
			$variation->set_attributes( array( 'pa_size' => $term->slug ) );
			$variation->set_status( 'publish' );

			$reg  = ( isset( $row['regular'] ) && '' !== trim( $row['regular'] ) ) ? wc_format_decimal( sanitize_text_field( $row['regular'] ) ) : $base_reg;
			$sale = ( isset( $row['sale'] ) && '' !== trim( $row['sale'] ) ) ? wc_format_decimal( sanitize_text_field( $row['sale'] ) ) : $base_sale;
			if ( '' !== $sale && (float) $sale >= (float) $reg ) {
				$sale = '';
			}
			$variation->set_regular_price( $reg );
			$variation->set_sale_price( $sale );

			$stock = isset( $row['stock'] ) ? max( 0, intval( $row['stock'] ) ) : 0;
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( $stock );
			$variation->set_stock_status( $stock > 0 ? 'instock' : 'outofstock' );

			$sku = isset( $row['sku'] ) ? sanitize_text_field( $row['sku'] ) : '';
			if ( '' === $sku && '' !== $parent_sku ) {
				$sku = $parent_sku . '-' . $code;
			}
			if ( '' !== $sku && $sku !== $variation->get_sku( 'edit' ) ) {
				try {
					$variation->set_sku( $sku );
				} catch ( Exception $e ) {
					// SKU already used elsewhere: keep the variation without that SKU rather than failing the save.
				}
			}
			$variation->save();
		}

		WC_Product_Variable::sync( $product_id );
		wc_delete_product_transients( $product_id );
	}

	/** Data + UI for the portal's Quick Add / Edit modals (wp-admin page and standalone portal page). */
	function aavni_sv_portal_ui() {
		if ( ! current_user_can( 'edit_products' ) ) {
			return;
		}
		$on_admin_page  = is_admin() && isset( $_GET['page'] ) && 'aavni-products' === sanitize_key( wp_unslash( $_GET['page'] ) );
		$on_portal_page = ! is_admin() && is_page_template( 'page-admin-portal.php' );
		if ( ! $on_admin_page && ! $on_portal_page ) {
			return;
		}

		$sizes = array();
		foreach ( aavni_sv_get_size_terms() as $code => $t ) {
			$sizes[] = array(
				'code' => $code,
				'slug' => $t->slug,
				'hint' => trim( preg_replace( '/^[^(]*\(?|\)\s*$/u', '', $t->name ) ),
			);
		}
		if ( empty( $sizes ) ) {
			return;
		}
		$clothing = array();
		foreach ( aavni_sv_clothing_cat_slugs() as $slug ) {
			$cat = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $cat ) {
				$clothing[] = (int) $cat->term_id;
			}
		}
		$products = array();
		$ids      = wc_get_products(
			array(
				'type'   => 'variable',
				'limit'  => -1,
				'status' => array( 'publish', 'draft', 'pending', 'private' ),
				'return' => 'ids',
			)
		);
		foreach ( $ids as $pid ) {
			$rows = array();
			foreach ( aavni_sv_get_variation_map( $pid ) as $slug => $vid ) {
				$v = wc_get_product( $vid );
				if ( ! $v ) {
					continue;
				}
				$rows[ $slug ] = array(
					'on'      => 'publish' === $v->get_status(),
					'stock'   => (int) $v->get_stock_quantity(),
					'regular' => (string) $v->get_regular_price( 'edit' ),
					'sale'    => (string) $v->get_sale_price( 'edit' ),
					'sku'     => (string) $v->get_sku( 'edit' ),
				);
			}
			$products[ $pid ] = $rows;
		}
		$config = array(
			'sizes'    => $sizes,
			'clothing' => $clothing,
			'products' => $products,
			'nonce'    => wp_create_nonce( 'aavni_sizes_save' ),
		);
		?>
<style id="aavni-sv-admin-css">
.aavni-sv-box{margin:4px 0 18px;padding:16px;border:1px solid #E7DED3;border-radius:10px;background:#FCFAF7}
.aavni-sv-toggle{display:flex;gap:10px;align-items:center;font-weight:600;color:#1B1A18;cursor:pointer}
.aavni-sv-toggle input{width:18px;height:18px;margin:0}
.aavni-sv-body{margin-top:12px}
.aavni-sv-help{margin:0 0 10px;font-size:12.5px;color:#6B635A}
.aavni-sv-warn{margin:0 0 10px;padding:8px 10px;font-size:12.5px;color:#7A4B12;background:#FFF5E6;border-radius:6px}
.aavni-sv-table{width:100%;border-collapse:collapse;font-size:13px}
.aavni-sv-table th{text-align:left;font-weight:600;color:#6B635A;padding:6px;border-bottom:1px solid #E7DED3;white-space:nowrap}
.aavni-sv-table td{padding:6px;border-bottom:1px solid #F0EAE2;vertical-align:middle}
.aavni-sv-table input[type=number],.aavni-sv-table input[type=text]{width:100%;min-width:70px;box-sizing:border-box;padding:6px 8px;border:1px solid #DDD3C7;border-radius:6px}
.aavni-sv-table input:disabled{background:#F4F1ED;color:#AAA}
.aavni-sv-code{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:32px;padding:0 8px;border:1px solid #CFC5B8;border-radius:6px;font-weight:700;background:#fff}
.aavni-sv-row.is-on .aavni-sv-code{background:#1B1A18;border-color:#1B1A18;color:#fff}
.aavni-sv-hint{display:block;font-size:11px;color:#8A8178;margin-top:2px}
.aavni-sv-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px;font-size:12.5px}
.aavni-sv-actions button{padding:6px 12px;border:1px solid #CFC5B8;border-radius:6px;background:#fff;cursor:pointer;font-size:12.5px}
.aavni-sv-actions input{width:80px;padding:5px 8px;border:1px solid #DDD3C7;border-radius:6px}
.aavni-sv-err{margin:10px 0 0;color:#B42318;font-weight:600}
.aavni-sv-stock-note{display:block;margin-top:4px;font-size:12px;color:#7A4B12}
@media (max-width:700px){.aavni-sv-table thead{display:none}.aavni-sv-table tr{display:grid;grid-template-columns:repeat(2,1fr);gap:6px;padding:8px 0;border-bottom:1px solid #E7DED3}.aavni-sv-table td{border:0;padding:2px}.aavni-sv-table td[data-l]::before{content:attr(data-l);display:block;font-size:11px;color:#8A8178}}
</style>
<script id="aavni-sv-admin-js">
window.AAVNI_SIZES = <?php echo wp_json_encode( $config ); ?>;
(function () {
	var C = window.AAVNI_SIZES;
	if (!C || !C.sizes || !C.sizes.length) { return; }

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

	function buildBox(prefix) {
		var stock = document.getElementById(prefix + '_stock');
		if (!stock || !stock.form || stock.form.querySelector('.aavni-sv-box')) { return null; }
		var rows = C.sizes.map(function (s) {
			var n = 'aavni_size[' + s.code + ']';
			return '<tr class="aavni-sv-row" data-code="' + esc(s.code) + '" data-slug="' + esc(s.slug) + '">' +
				'<td><label style="display:flex;gap:8px;align-items:center;cursor:pointer"><input type="checkbox" class="sv-on" name="' + n + '[on]" value="1">' +
				'<span><span class="aavni-sv-code">' + esc(s.code) + '</span>' + (s.hint ? '<span class="aavni-sv-hint">' + esc(s.hint) + '</span>' : '') + '</span></label></td>' +
				'<td data-l="Stock"><input type="number" class="sv-stock" name="' + n + '[stock]" min="0" step="1" value="0"></td>' +
				'<td data-l="Price ₹ (optional)"><input type="number" class="sv-reg" name="' + n + '[regular]" min="0" step="0.01" placeholder="Main price"></td>' +
				'<td data-l="Sale ₹ (optional)"><input type="number" class="sv-sale" name="' + n + '[sale]" min="0" step="0.01" placeholder="Main sale"></td>' +
				'<td data-l="SKU (optional)"><input type="text" class="sv-sku" name="' + n + '[sku]" placeholder="Auto"></td></tr>';
		}).join('');
		var box = document.createElement('div');
		box.className = 'aavni-sv-box';
		box.setAttribute('data-prefix', prefix);
		box.innerHTML =
			'<label class="aavni-sv-toggle"><input type="checkbox" class="sv-enabled" name="aavni_sizes_enabled" value="1"> This product comes in sizes (S – XXL)</label>' +
			'<input type="hidden" class="sv-nonce" name="aavni_sizes_nonce" value="' + esc(C.nonce) + '">' +
			'<div class="aavni-sv-body" hidden>' +
			'<p class="aavni-sv-warn sv-convert-warn" hidden>This product currently has no sizes. Saving with sizes switched on turns it into a sized product, and its single stock number is replaced by the per-size stock below.</p>' +
			'<p class="aavni-sv-help">Tick each size this product is available in and enter its stock. Leave price fields blank to use the main Regular / Sale price above. SKU is filled automatically from the product SKU (e.g. AAV-KUR-101-M) if left blank.</p>' +
			'<table class="aavni-sv-table"><thead><tr><th>Size</th><th>Stock</th><th>Price ₹ <small>(optional)</small></th><th>Sale ₹ <small>(optional)</small></th><th>SKU <small>(optional)</small></th></tr></thead><tbody>' + rows + '</tbody></table>' +
			'<div class="aavni-sv-actions"><button type="button" class="sv-all">Tick all sizes</button><span>Stock for all ticked sizes:</span><input type="number" min="0" step="1" class="sv-bulk"><button type="button" class="sv-bulk-apply">Apply</button></div>' +
			'<p class="aavni-sv-err" hidden>Please tick at least one size, or switch sizes off.</p></div>';

		var row = stock.parentElement && stock.parentElement.parentElement;
		if (row && row.parentElement) { row.parentElement.insertBefore(box, row.nextSibling); } else { stock.form.appendChild(box); }

		var note = document.createElement('small');
		note.className = 'aavni-sv-stock-note';
		note.hidden = true;
		note.textContent = 'Stock is managed per size below.';
		stock.parentElement.appendChild(note);

		wire(box, prefix);
		return box;
	}

	function syncState(box) {
		var prefix = box.getAttribute('data-prefix');
		var on = box.querySelector('.sv-enabled').checked;
		box.querySelector('.aavni-sv-body').hidden = !on;
		box.querySelector('.sv-nonce').disabled = !on;
		box.querySelectorAll('.aavni-sv-row').forEach(function (tr) {
			var ticked = tr.querySelector('.sv-on').checked;
			tr.classList.toggle('is-on', on && ticked);
			tr.querySelector('.sv-on').disabled = !on;
			tr.querySelectorAll('.sv-stock,.sv-reg,.sv-sale,.sv-sku').forEach(function (i) { i.disabled = !on || !ticked; });
		});
		var stock = document.getElementById(prefix + '_stock');
		if (stock) {
			stock.readOnly = on;
			stock.style.opacity = on ? '.5' : '';
			var note = stock.parentElement.querySelector('.aavni-sv-stock-note');
			if (note) { note.hidden = !on; }
		}
		var status = document.getElementById(prefix + '_stock_status');
		if (status) { status.style.opacity = on ? '.5' : ''; }
		if (!on) { box.querySelector('.aavni-sv-err').hidden = true; }
	}

	function wire(box, prefix) {
		box.addEventListener('change', function (e) {
			if (e.target.classList.contains('sv-enabled')) { box.dataset.touched = '1'; }
			syncState(box);
		});
		box.querySelector('.sv-all').addEventListener('click', function () {
			box.querySelectorAll('.sv-on').forEach(function (c) { c.checked = true; });
			syncState(box);
		});
		box.querySelector('.sv-bulk-apply').addEventListener('click', function () {
			var v = box.querySelector('.sv-bulk').value;
			if (v === '') { return; }
			box.querySelectorAll('.aavni-sv-row').forEach(function (tr) {
				if (tr.querySelector('.sv-on').checked) { tr.querySelector('.sv-stock').value = Math.max(0, parseInt(v, 10) || 0); }
			});
		});
		box.closest('form').addEventListener('submit', function (e) {
			if (!box.querySelector('.sv-enabled').checked) { return; }
			if (!box.querySelector('.sv-on:checked')) {
				e.preventDefault();
				e.stopImmediatePropagation();
				box.querySelector('.aavni-sv-err').hidden = false;
				box.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
		}, true);

		if (prefix === 'qa') {
			var cat = document.getElementById('qa_cat');
			if (cat) {
				cat.addEventListener('change', function () {
					if (box.dataset.touched) { return; }
					box.querySelector('.sv-enabled').checked = C.clothing.indexOf(parseInt(cat.value, 10)) !== -1;
					syncState(box);
				});
			}
		}
		syncState(box);
	}

	function mostCommon(list) {
		var c = {}, best = '', n = 0;
		list.forEach(function (v) { if (v === '' || v == null) { return; } c[v] = (c[v] || 0) + 1; if (c[v] > n) { n = c[v]; best = v; } });
		return best;
	}

	function fillEdit(box, btn) {
		var id = btn.getAttribute('data-id');
		var data = C.products[id];
		var basePrice = btn.getAttribute('data-regular-price') || '';
		var baseSale = btn.getAttribute('data-sale-price') || '';
		if (data) {
			// Sized products keep prices on each size: show the most common one as the main price (the portal requires it).
			var live = Object.keys(data).map(function (k) { return data[k]; }).filter(function (r) { return r.on; });
			var regInput = document.getElementById('edit_reg_price');
			var saleInput = document.getElementById('edit_sale_price');
			if (basePrice === '') { basePrice = mostCommon(live.map(function (r) { return r.regular; })); if (regInput && regInput.value === '') { regInput.value = basePrice; } }
			if (baseSale === '') { baseSale = mostCommon(live.map(function (r) { return r.sale; })); if (saleInput && saleInput.value === '') { saleInput.value = baseSale; } }
		}
		box.dataset.touched = '';
		box.querySelector('.sv-enabled').checked = !!data;
		box.querySelector('.sv-convert-warn').hidden = !!data;
		box.querySelector('.aavni-sv-err').hidden = true;
		box.querySelectorAll('.aavni-sv-row').forEach(function (tr) {
			var r = data ? data[tr.getAttribute('data-slug')] : null;
			tr.querySelector('.sv-on').checked = !!(r && r.on);
			tr.querySelector('.sv-stock').value = r ? r.stock : 0;
			tr.querySelector('.sv-reg').value = (r && r.regular !== '' && r.regular !== basePrice) ? r.regular : '';
			tr.querySelector('.sv-sale').value = (r && r.sale !== '' && r.sale !== baseSale) ? r.sale : '';
			tr.querySelector('.sv-sku').value = r ? r.sku : '';
		});
		syncState(box);
	}

	function init() {
		buildBox('qa');
		var editBox = buildBox('edit');
		if (editBox) {
			document.addEventListener('click', function (e) {
				var btn = e.target.closest && e.target.closest('.aavni-trigger-edit-product');
				if (btn) { setTimeout(function () { fillEdit(editBox, btn); }, 0); }
			});
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
</script>
		<?php
	}
	add_action( 'admin_footer', 'aavni_sv_portal_ui' );
	add_action( 'wp_footer', 'aavni_sv_portal_ui' );

	/** Show the chosen size as its own "Size: M" line in cart, checkout, emails and admin orders. */
	add_filter( 'woocommerce_product_variation_title_include_attributes', '__return_false' );

	/** Server-side safety net: never allow a hidden (unticked) size into the cart. */
	function aavni_sv_validate_add_to_cart( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation || 'publish' !== $variation->get_status() || ! $variation->is_in_stock() ) {
				wc_add_notice( __( 'Sorry, this size is currently unavailable. Please choose another size.', 'aavni' ), 'error' );
				return false;
			}
		}
		return $passed;
	}
	add_filter( 'woocommerce_add_to_cart_validation', 'aavni_sv_validate_add_to_cart', 10, 4 );

	/** Friendlier message than WooCommerce's default when no size is chosen. */
	function aavni_sv_variation_script_text( $params, $handle ) {
		if ( 'wc-add-to-cart-variation' === $handle && is_array( $params ) ) {
			$params['i18n_make_a_selection_text'] = __( 'Please select a size before adding this product to your bag.', 'aavni' );
		}
		return $params;
	}
	add_filter( 'woocommerce_get_script_data', 'aavni_sv_variation_script_text', 10, 2 );

	/** The portal's order screens print item names only: add the size there (display only, nothing is saved). */
	function aavni_sv_portal_order_item_name( $name, $item ) {
		if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
			return $name;
		}
		$on_orders_admin = is_admin() && ! wp_doing_ajax() && isset( $_GET['page'] ) && 'aavni-orders' === sanitize_key( wp_unslash( $_GET['page'] ) );
		$on_portal_page  = ! is_admin() && did_action( 'wp' ) && is_page_template( 'page-admin-portal.php' );
		if ( ! $on_orders_admin && ! $on_portal_page ) {
			return $name;
		}
		$size = (string) $item->get_meta( 'pa_size', true );
		if ( '' === $size ) {
			$simple_size = (string) $item->get_meta( 'Size', true );
			if ( '' === $simple_size ) {
				return $name;
			}
			return ( false !== strpos( $name, $simple_size ) ) ? $name : $name . ' — Size: ' . $simple_size;
		}
		$term  = get_term_by( 'slug', $size, 'pa_size' );
		$label = $term ? $term->name : strtoupper( $size );
		if ( false !== strpos( $name, $label ) ) {
			return $name;
		}
		return $name . ' — Size: ' . $label;
	}
	add_filter( 'woocommerce_order_item_get_name', 'aavni_sv_portal_order_item_name', 10, 2 );
}
/* ===================== END AAVNI SIZE VARIATIONS ===================== */

/* ==========================================================================
 * AAVNI BATCH A — TRUST & ACCURACY FIXES — added 2026-12-02
 * Switches off fake or unverifiable content printed by
 * inc/aavni-woocommerce-enhancements.php WITHOUT deleting that file's code,
 * removes the duplicate breadcrumb, and corrects the COD thank-you message.
 * Remove this whole block to restore the previous behaviour exactly.
 * ========================================================================== */
if ( ! function_exists( 'aavni_ba_setup' ) ) {

	/** Unhook the fake / misleading output (runs on init, after the theme and WooCommerce register their hooks, so AJAX-rendered cards are covered too). */
	function aavni_ba_setup() {
		// Product page: fixed "4.2 ★ (85 Amazon customer reviews)" + "Verified Authentic" row.
		remove_action( 'woocommerce_single_product_summary', 'aavni_single_brand_and_ratings', 6 );
		// Product page: offers box (AAVNI10 coupon does not exist; ₹100 cashback needs Razorpay, which is on hold).
		remove_action( 'woocommerce_single_product_summary', 'aavni_single_offers_widget', 12 );
		// Product cards: "Amazon Bestseller" + "100% Pure Cotton" on every card.
		remove_action( 'woocommerce_before_shop_loop_item_title', 'aavni_archive_product_badges', 15 );
		// Product cards: fixed "4.2 ★ (85)" rating.
		remove_action( 'woocommerce_after_shop_loop_item_title', 'aavni_archive_product_meta', 5 );
		// Product cards: fixed "Available in 4 Colors" dots and "S M L XL" tags on every product.
		remove_action( 'woocommerce_after_shop_loop_item_title', 'aavni_archive_swatches_and_sizes', 15 );
		// woocommerce.php already prints a breadcrumb above the content: never print WooCommerce's default one as well.
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
	}
	add_action( 'init', 'aavni_ba_setup', 20 );

	/** Duplicate breadcrumb on product pages: Astra adds a second one inside the product summary (added late, so removed here). */
	function aavni_ba_single_breadcrumb_dedupe() {
		$priority = has_action( 'woocommerce_single_product_summary', 'woocommerce_breadcrumb' );
		if ( false !== $priority ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_breadcrumb', $priority );
		}
	}
	add_action( 'woocommerce_before_single_product', 'aavni_ba_single_breadcrumb_dedupe', 1 );

	/** Product page: brand & primary category eyebrow (replaces separate Brand + Category blocks). */
	function aavni_ba_single_brand() {
		global $product;
		$cat_html = '';
		if ( $product instanceof WC_Product ) {
			$terms = get_the_terms( $product->get_id(), 'product_cat' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				$first_cat = reset( $terms );
				$cat_html  = ' <span class="aavni-eyebrow-sep">&middot;</span> <a href="' . esc_url( get_term_link( $first_cat ) ) . '">' . esc_html( $first_cat->name ) . '</a>';
			}
		}
		echo '<div class="aavni-single-meta-row">'
			. '<a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">AAVNI</a>'
			. $cat_html // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
			. '</div>';
	}
	add_action( 'woocommerce_single_product_summary', 'aavni_ba_single_brand', 6 );

	/** Product cards: keep the real discount badge; "Featured" only for products the owner marked as featured. */
	function aavni_ba_archive_badges() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$badges = '';
		if ( $product->is_featured() ) {
			$badges .= '<span class="aavni-badge aavni-badge-bestseller">' . esc_html__( 'Featured', 'aavni' ) . '</span>';
		}
		if ( $product->is_on_sale() ) {
			$regular = (float) $product->get_regular_price();
			$sale    = (float) $product->get_sale_price();
			if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
				$badges .= '<span class="aavni-badge aavni-badge-discount">' . esc_html( sprintf( __( 'SAVE %d%%', 'aavni' ), round( ( ( $regular - $sale ) / $regular ) * 100 ) ) ) . '</span>';
			}
		}
		if ( '' !== $badges ) {
			echo '<div class="aavni-card-badge-container">' . $badges . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
		}
	}
	add_action( 'woocommerce_before_shop_loop_item_title', 'aavni_ba_archive_badges', 15 );

	/** A published, unexpired coupon with usage left, or null. Only real coupons are ever advertised. */
	function aavni_ba_get_live_coupon( $code ) {
		if ( ! function_exists( 'wc_coupons_enabled' ) || ! wc_coupons_enabled() ) {
			return null;
		}
		$coupon = new WC_Coupon( $code );
		if ( ! $coupon->get_id() || 'publish' !== get_post_status( $coupon->get_id() ) ) {
			return null;
		}
		$expires = $coupon->get_date_expires();
		if ( $expires && $expires->getTimestamp() < time() ) {
			return null;
		}
		if ( $coupon->get_usage_limit() > 0 && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) {
			return null;
		}
		if ( ! in_array( $coupon->get_discount_type(), array( 'percent', 'fixed_cart', 'fixed_product' ), true ) || (float) $coupon->get_amount() <= 0 ) {
			return null;
		}
		return $coupon;
	}

	/** Offers box: only real information. Coupon card appears automatically if AAVNI10 is ever created and valid. */
	function aavni_ba_offers_widget() {
		$cards  = '';
		$coupon = aavni_ba_get_live_coupon( 'AAVNI10' );
		if ( $coupon ) {
			$amount = (float) $coupon->get_amount();
			$label  = ( 'percent' === $coupon->get_discount_type() )
				? sprintf( __( 'Extra %s%% off', 'aavni' ), wc_format_localized_decimal( $amount ) )
				: sprintf( __( '%s off', 'aavni' ), wp_strip_all_tags( wc_price( $amount ) ) );
			$min    = (float) $coupon->get_minimum_amount();
			$terms  = $min > 0 ? sprintf( __( ' on orders above %s', 'aavni' ), wp_strip_all_tags( wc_price( $min ) ) ) : '';
			$cards .= '<div class="aavni-offer-card"><span class="aavni-offer-tag">' . esc_html__( 'COUPON', 'aavni' ) . '</span>'
				. '<strong>' . esc_html( $label ) . '</strong>'
				. '<p>' . esc_html__( 'Use code', 'aavni' ) . ' <code style="background:#FFF; padding:2px 6px; border:1px dashed #C5A880; font-weight:700; color:#A85A48;">' . esc_html( strtoupper( $coupon->get_code() ) ) . '</code> ' . esc_html__( 'at checkout', 'aavni' ) . esc_html( $terms ) . '.</p></div>';
		}
		// Existing store delivery promise, kept word for word from the original box.
		$cards .= '<div class="aavni-offer-card"><span class="aavni-offer-tag">' . esc_html__( 'SHIPPING', 'aavni' ) . '</span>'
			. '<strong>' . esc_html__( 'Free Express Delivery', 'aavni' ) . '</strong>'
			. '<p>' . esc_html__( 'Complimentary doorstep delivery on orders above ₹999.', 'aavni' ) . '</p></div>';

		echo '<div class="aavni-offers-box"><div class="aavni-offers-header">'
			. '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#C5A880" stroke-width="2" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>'
			. '<strong>' . esc_html( $coupon ? __( 'Offers & Delivery', 'aavni' ) : __( 'Delivery', 'aavni' ) ) . '</strong></div>'
			. '<div class="aavni-offers-cards">' . $cards . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above.
	}
	add_action( 'woocommerce_single_product_summary', 'aavni_ba_offers_widget', 12 );

	/** Product tabs: remove the fixed "Amazon Verified Reviews (85)" tab; WooCommerce's real Reviews tab stays. */
	function aavni_ba_product_tabs( $tabs ) {
		unset( $tabs['aavni_reviews_tab'] );
		return $tabs;
	}
	add_filter( 'woocommerce_product_tabs', 'aavni_ba_product_tabs', 99 );

	/**
	 * Thank-you text. The Razorpay plugin replaces this text for EVERY order with
	 * "Your account has been charged…". Correct it for non-Razorpay orders only;
	 * Razorpay orders keep Razorpay's own text. The Razorpay plugin is not modified.
	 */
	function aavni_ba_thankyou_text( $text, $order ) {
		if ( ! $order instanceof WC_Order ) {
			return $text;
		}
		$method = $order->get_payment_method();
		if ( 'razorpay' === $method ) {
			return $text;
		}
		if ( 'cod' === $method ) {
			return __( 'Thank you for shopping with AAVNI. Your order has been received and we will start processing it soon. You will pay in cash when your order is delivered.', 'aavni' );
		}
		return __( 'Thank you for shopping with AAVNI. Your order has been received.', 'aavni' );
	}
	add_filter( 'woocommerce_thankyou_order_received_text', 'aavni_ba_thankyou_text', 99, 2 );
}
/* ===================== END AAVNI BATCH A ===================== */

/* ==========================================================================
 * AAVNI SHIPPING — hide Flat rate when Free shipping is available — added 2026-12-02
 * WooCommerce settings: Free shipping (minimum ₹999, after coupons) + Flat rate ₹79.
 * When an order qualifies for Free shipping, the paid Flat rate is hidden so a
 * customer can never be charged by mistake. Only 'flat_rate' rates are hidden;
 * any other shipping method (e.g. a future courier integration) is left untouched.
 * Remove this block to show both methods again.
 * ========================================================================== */
if ( ! function_exists( 'aavni_ship_hide_flat_when_free' ) ) {
	function aavni_ship_hide_flat_when_free( $rates ) {
		$has_free = false;
		foreach ( $rates as $rate ) {
			if ( is_object( $rate ) && method_exists( $rate, 'get_method_id' ) && 'free_shipping' === $rate->get_method_id() ) {
				$has_free = true;
				break;
			}
		}
		if ( ! $has_free ) {
			return $rates;
		}
		foreach ( $rates as $rate_id => $rate ) {
			if ( is_object( $rate ) && method_exists( $rate, 'get_method_id' ) && 'flat_rate' === $rate->get_method_id() ) {
				unset( $rates[ $rate_id ] );
			}
		}
		return $rates;
	}
	add_filter( 'woocommerce_package_rates', 'aavni_ship_hide_flat_when_free', 100 );
}
/* ===================== END AAVNI SHIPPING ===================== */

/* ==========================================================================
 * AAVNI PRODUCT PAGE — added 2026-12-02
 * - Exact "Please select your size." wording
 * - Genuine "% off" next to sale prices on the product page (from real prices)
 * - Honest "Delivery & payment" box built from the live WooCommerce settings
 *   (replaces the pincode checker, which reported delivery for any PIN without
 *   checking, and the trust strip with a conflicting return period)
 * - Selected size shown in My Account order pages (display only, nothing saved)
 * Remove this whole block to restore the previous behaviour.
 * ========================================================================== */
if ( ! function_exists( 'aavni_pp_setup' ) ) {

	function aavni_pp_setup() {
		remove_action( 'woocommerce_single_product_summary', 'aavni_single_delivery_and_trust', 35 );
		remove_action( 'woocommerce_single_product_summary', 'aavni_ba_offers_widget', 12 );
	}
	add_action( 'init', 'aavni_pp_setup', 30 );

	/** Fallback text WooCommerce shows if a size is not selected. */
	function aavni_pp_variation_text( $params, $handle ) {
		if ( 'wc-add-to-cart-variation' === $handle && is_array( $params ) ) {
			$params['i18n_make_a_selection_text'] = __( 'Please select your size.', 'aavni' );
		}
		return $params;
	}
	add_filter( 'woocommerce_get_script_data', 'aavni_pp_variation_text', 20, 2 );

	function aavni_pp_discount_pct( $regular, $sale ) {
		$regular = (float) $regular;
		$sale    = (float) $sale;
		if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
			return 0;
		}
		return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
	}

	function aavni_pp_discount_html( $pct ) {
		return $pct > 0 ? ' <span class="aavni-pp-discount">' . esc_html( sprintf( __( '%d%% off', 'aavni' ), $pct ) ) . '</span>' : '';
	}

	/** Product page main price (simple products on sale): add the genuine % off. */
	function aavni_pp_price_html( $html, $product ) {
		if ( ! doing_action( 'woocommerce_single_product_summary' ) || ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) || ! $product->is_on_sale() ) {
			return $html;
		}
		if ( (int) get_queried_object_id() !== (int) $product->get_id() ) {
			return $html;
		}
		return $html . aavni_pp_discount_html( aavni_pp_discount_pct( $product->get_regular_price(), $product->get_sale_price() ) );
	}
	add_filter( 'woocommerce_get_price_html', 'aavni_pp_price_html', 20, 2 );

	/** Sized products: the price shown after choosing a size gets the genuine % off for that size. */
	function aavni_pp_variation_data( $data, $parent, $variation ) {
		if ( is_array( $data ) && ! empty( $data['price_html'] ) && $variation instanceof WC_Product && $variation->is_on_sale() ) {
			$badge = aavni_pp_discount_html( aavni_pp_discount_pct( $variation->get_regular_price(), $variation->get_sale_price() ) );
			$pos   = strrpos( $data['price_html'], '</span>' );
			$data['price_html'] = ( false !== $pos ) ? substr_replace( $data['price_html'], $badge . '</span>', $pos, 7 ) : $data['price_html'] . $badge;
		}
		return $data;
	}
	add_filter( 'woocommerce_available_variation', 'aavni_pp_variation_data', 20, 3 );

	function aavni_pp_money( $amount ) {
		$amount = (float) $amount;
		return wp_strip_all_tags( wc_price( $amount, array( 'decimals' => ( floor( $amount ) === $amount ) ? 0 : 2 ) ) );
	}

	/** Reads the live shipping rules, so the text always matches what checkout charges. */
	function aavni_pp_shipping_rules() {
		$rules = array( 'free_min' => null, 'flat' => null );
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return $rules;
		}
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			if ( empty( $zone['shipping_methods'] ) ) {
				continue;
			}
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( ! is_object( $method ) || 'yes' !== $method->enabled ) {
					continue;
				}
				if ( 'free_shipping' === $method->id && 'min_amount' === $method->get_option( 'requires' ) ) {
					$rules['free_min'] = (float) $method->get_option( 'min_amount' );
				}
				if ( 'flat_rate' === $method->id ) {
					$rules['flat'] = $method->get_option( 'cost' );
				}
			}
		}
		return $rules;
	}

	/** "Delivery & payment" box under Add to Cart: only facts taken from the store settings. */
	function aavni_pp_delivery_info() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$rows  = array();
		$rules = aavni_pp_shipping_rules();
		if ( null !== $rules['free_min'] && $rules['free_min'] > 0 ) {
			$line = sprintf( __( 'Free delivery on orders of %s and above.', 'aavni' ), aavni_pp_money( $rules['free_min'] ) );
			if ( is_numeric( $rules['flat'] ) && (float) $rules['flat'] > 0 ) {
				$line .= ' ' . sprintf( __( 'A %s delivery charge applies below that.', 'aavni' ), aavni_pp_money( $rules['flat'] ) );
			}
			$rows[] = array( __( 'Delivery', 'aavni' ), $line );
		}
		$gateways = ( function_exists( 'WC' ) && WC()->payment_gateways() ) ? WC()->payment_gateways()->payment_gateways() : array();
		if ( isset( $gateways['cod'] ) && 'yes' === $gateways['cod']->enabled ) {
			$rows[] = array( __( 'Payment', 'aavni' ), __( 'Cash on Delivery available.', 'aavni' ) );
		}
		if ( function_exists( 'aavni_ba_get_live_coupon' ) ) {
			$coupon = aavni_ba_get_live_coupon( 'AAVNI10' );
			if ( $coupon ) {
				$off    = ( 'percent' === $coupon->get_discount_type() ) ? sprintf( __( '%s%% off', 'aavni' ), wc_format_localized_decimal( (float) $coupon->get_amount() ) ) : sprintf( __( '%s off', 'aavni' ), aavni_pp_money( $coupon->get_amount() ) );
				$rows[] = array( __( 'Offer', 'aavni' ), sprintf( __( 'Use code %1$s at checkout for %2$s.', 'aavni' ), strtoupper( $coupon->get_code() ), $off ) );
			}
		}
		if ( empty( $rows ) ) {
			return;
		}
		echo '<div class="aavni-pp-info"><p class="aavni-pp-info-title">' . esc_html__( 'Delivery & payment', 'aavni' ) . '</p><ul>';
		foreach ( $rows as $row ) {
			echo '<li><span class="aavni-pp-info-label">' . esc_html( $row[0] ) . '</span><span class="aavni-pp-info-text">' . esc_html( $row[1] ) . '</span></li>';
		}
		echo '</ul></div>';
	}
	add_action( 'astra_woo_single_short_description_after', 'aavni_pp_delivery_info', 10 );

	/** My Account order pages print item names without size: add it (display only). */
	function aavni_pp_account_item_name( $name, $item ) {
		if ( is_admin() || ! is_a( $item, 'WC_Order_Item_Product' ) || ! did_action( 'wp' ) || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return $name;
		}
		$size = (string) $item->get_meta( 'pa_size', true );
		if ( '' === $size ) {
			$simple_size = (string) $item->get_meta( 'Size', true );
			if ( '' === $simple_size ) {
				return $name;
			}
			return ( false !== strpos( $name, $simple_size ) ) ? $name : $name . ' — ' . sprintf( __( 'Size: %s', 'aavni' ), $simple_size );
		}
		$term  = get_term_by( 'slug', $size, 'pa_size' );
		$label = $term ? $term->name : strtoupper( $size );
		if ( false !== strpos( $name, $label ) ) {
			return $name;
		}
		return $name . ' — ' . sprintf( __( 'Size: %s', 'aavni' ), $label );
	}
	add_filter( 'woocommerce_order_item_get_name', 'aavni_pp_account_item_name', 10, 2 );
}
/* ===================== END AAVNI PRODUCT PAGE ===================== */

/* ==========================================================================
 * AAVNI SIMPLE PRODUCT SIZE SELECTOR & CLEAN SINGLE PRODUCT SUMMARY — 2026-12-02
 * Allows customers to choose a size (S - XXL) before adding ANY simple
 * clothing product to bag / buying now, and keeps single product titles clean.
 * ========================================================================== */
if ( ! function_exists( 'aavni_sp_get_size_choices' ) ) {

	/**
	 * Build standardized S - XXL choices from pa_size terms (or safe defaults).
	 */
	function aavni_sp_get_size_choices() {
		$choices = array();
		if ( function_exists( 'aavni_sv_get_size_terms' ) ) {
			$terms = aavni_sv_get_size_terms();
			foreach ( $terms as $code => $term ) {
				$hint             = trim( preg_replace( '/^[^(]*\(?|\)\s*$/u', '', $term->name ) );
				$choices[ $code ] = array(
					'code'  => $code,
					'hint'  => $hint,
					'label' => $hint ? sprintf( '%s (%s)', $code, $hint ) : $code,
				);
			}
		}
		if ( empty( $choices ) ) {
			$defaults = array(
				'S'   => '36"',
				'M'   => '38"',
				'L'   => '40"',
				'XL'  => '42"',
				'XXL' => '44"',
			);
			foreach ( $defaults as $code => $hint ) {
				$choices[ $code ] = array(
					'code'  => $code,
					'hint'  => $hint,
					'label' => sprintf( '%s (%s)', $code, $hint ),
				);
			}
		}
		return $choices;
	}

	/**
	 * Split pipe-stuffed product title into crisp Title + clean 1-line Subtitle,
	 * and set Astra's summary structure so Size & Add to Cart appear above the fold.
	 */
	function aavni_sp_parse_title( $raw_title ) {
		$raw_title = trim( (string) $raw_title );
		if ( false === strpos( $raw_title, '|' ) ) {
			return array( 'title' => $raw_title, 'subtitle' => '' );
		}
		$parts = array_values( array_filter( array_map( 'trim', explode( '|', $raw_title ) ) ) );
		if ( empty( $parts ) ) {
			return array( 'title' => $raw_title, 'subtitle' => '' );
		}
		$main = $parts[0];
		$sub_parts = array();
		if ( ! empty( $parts[1] ) ) {
			$sub_parts[] = $parts[1];
		}
		$last = end( $parts );
		if ( count( $parts ) >= 3 && strlen( $last ) <= 24 && false === stripos( $main . ' ' . ( $parts[1] ?? '' ), $last ) && false === stripos( $last, 'size-' ) && false === stripos( $last, 'combo' ) ) {
			$sub_parts[] = $last;
		}
		return array(
			'title'    => $main,
			'subtitle' => implode( ' · ', $sub_parts ),
		);
	}

	function aavni_sp_filter_astra_title( $title, $post_id = 0 ) {
		$parsed = aavni_sp_parse_title( $title );
		return $parsed['title'];
	}

	add_action( 'astra_woo_single_title_before', function () {
		add_filter( 'the_title', 'aavni_sp_filter_astra_title', 20, 2 );
	} );

	add_action( 'astra_woo_single_title_after', function () {
		remove_filter( 'the_title', 'aavni_sp_filter_astra_title', 20 );
		global $product;
		if ( $product instanceof WC_Product ) {
			$parsed = aavni_sp_parse_title( $product->get_name() );
			if ( ! empty( $parsed['subtitle'] ) ) {
				echo '<p class="aavni-sp-subtitle">' . esc_html( $parsed['subtitle'] ) . '</p>';
			}
		}
	} );

	/**
	 * Reorder Astra single product summary cleanly:
	 * Title -> Ratings -> Price -> Size & Add to Cart -> Short Desc -> Delivery -> SKU Meta.
	 */
	add_filter( 'astra_woo_single_product_structure', function ( $structure ) {
		return array( 'title', 'ratings', 'price', 'add_cart', 'short_desc', 'meta' );
	}, 20 );

	/**
	 * Format ALL-CAPS bullet lines (e.g. "PREMIUM COTTON FABRIC: ...") in product details tab cleanly.
	 */
	add_filter( 'the_content', function ( $content ) {
		if ( ! is_product() || ! in_the_loop() && ! doing_action( 'woocommerce_product_tabs' ) ) {
			// Check if we're rendering inside WooCommerce description tab.
			if ( ! doing_action( 'woocommerce_product_description_heading' ) && false === strpos( $content, 'PREMIUM' ) && false === strpos( $content, ':' ) ) {
				return $content;
			}
		}
		if ( is_product() && preg_match( '/[A-Z][A-Z\s\-]{4,35}:\s/', wp_strip_all_tags( $content ) ) ) {
			$plain_lines = preg_split( '/<br\s*\/?>|\r\n|\r|\n/', $content );
			$items       = array();
			foreach ( $plain_lines as $line ) {
				$text = trim( wp_strip_all_tags( $line ) );
				if ( '' === $text ) {
					continue;
				}
				if ( preg_match( '/^([A-Z][A-Z0-9\s\-&\/]{2,40}):\s*(.+)$/u', $text, $m ) ) {
					$label   = ucwords( strtolower( trim( $m[1] ) ) );
					$items[] = '<li><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( trim( $m[2] ) ) . '</li>';
				} else {
					$items[] = '<li>' . esc_html( $text ) . '</li>';
				}
			}
			if ( ! empty( $items ) ) {
				return '<ul class="aavni-sp-feature-list">' . implode( '', $items ) . '</ul>';
			}
		}
		return $content;
	}, 20 );

	/**
	 * Render clean S - XXL size pills on simple purchasable products.
	 */
	function aavni_sp_render_simple_size_selector() {
		global $product;
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'simple' ) ) {
			return;
		}
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}

		$choices = aavni_sp_get_size_choices();
		if ( empty( $choices ) ) {
			return;
		}
		?>
		<div class="aavni-simple-size-wrap" id="aavniSimpleSizeWrap">
			<div class="aavni-size-header-row">
				<span class="aavni-size-label"><?php esc_html_e( 'Select Size', 'aavni' ); ?></span>
				<a href="#" class="aavni-size-guide-toggle"><?php esc_html_e( 'Size Chart', 'aavni' ); ?></a>
			</div>
			<input type="hidden" name="aavni_has_simple_sizes" value="1" />
			<input type="hidden" name="aavni_selected_size" id="aavniSelectedSize" value="" />
			<div class="aavni-visual-sizes" role="radiogroup" aria-label="<?php esc_attr_e( 'Select size', 'aavni' ); ?>">
				<?php foreach ( $choices as $item ) : ?>
					<button type="button"
							class="aavni-size-btn"
							role="radio"
							aria-checked="false"
							data-val="<?php echo esc_attr( $item['label'] ); ?>">
						<span class="aavni-size-code"><?php echo esc_html( $item['code'] ); ?></span>
						<?php if ( ! empty( $item['hint'] ) ) : ?>
							<span class="aavni-size-hint"><?php echo esc_html( $item['hint'] ); ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
			<p class="aavni-size-msg" role="alert" hidden><?php esc_html_e( 'Please select your size.', 'aavni' ); ?></p>
		</div>
		<?php
	}
	add_action( 'woocommerce_before_add_to_cart_button', 'aavni_sp_render_simple_size_selector', 10 );

	/**
	 * Server-side validation when simple size selector form is submitted.
	 */
	function aavni_sp_validate_simple_size( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( $variation_id ) {
			return $passed;
		}
		if ( ! isset( $_POST['aavni_has_simple_sizes'] ) ) {
			return $passed;
		}
		$selected = isset( $_POST['aavni_selected_size'] ) ? sanitize_text_field( wp_unslash( $_POST['aavni_selected_size'] ) ) : '';
		if ( '' === $selected ) {
			wc_add_notice( __( 'Please select your size before adding this product to your bag.', 'aavni' ), 'error' );
			return false;
		}
		$valid_labels = wp_list_pluck( aavni_sp_get_size_choices(), 'label' );
		if ( ! in_array( $selected, $valid_labels, true ) ) {
			wc_add_notice( __( 'Invalid size selected. Please choose a valid size.', 'aavni' ), 'error' );
			return false;
		}
		return $passed;
	}
	add_filter( 'woocommerce_add_to_cart_validation', 'aavni_sp_validate_simple_size', 10, 4 );

	/**
	 * Store chosen size on the WooCommerce cart item.
	 */
	function aavni_sp_add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
		if ( $variation_id ) {
			return $cart_item_data;
		}
		if ( ! empty( $_POST['aavni_selected_size'] ) ) {
			$selected = sanitize_text_field( wp_unslash( $_POST['aavni_selected_size'] ) );
			$valid_labels = wp_list_pluck( aavni_sp_get_size_choices(), 'label' );
			if ( in_array( $selected, $valid_labels, true ) ) {
				$cart_item_data['aavni_selected_size'] = $selected;
			}
		}
		return $cart_item_data;
	}
	add_filter( 'woocommerce_add_cart_item_data', 'aavni_sp_add_cart_item_data', 10, 3 );

	/**
	 * Show chosen size in Cart & Checkout item breakdown.
	 */
	function aavni_sp_display_cart_item_size( $item_data, $cart_item ) {
		if ( ! empty( $cart_item['aavni_selected_size'] ) ) {
			$item_data[] = array(
				'key'     => __( 'Size', 'aavni' ),
				'value'   => sanitize_text_field( $cart_item['aavni_selected_size'] ),
				'display' => '',
			);
		}
		return $item_data;
	}
	add_filter( 'woocommerce_get_item_data', 'aavni_sp_display_cart_item_size', 10, 2 );

	/**
	 * Save chosen size to Order Item Metadata during checkout.
	 */
	function aavni_sp_save_order_item_size( $item, $cart_item_key, $values, $order ) {
		if ( ! empty( $values['aavni_selected_size'] ) ) {
			$item->add_meta_data( 'Size', sanitize_text_field( $values['aavni_selected_size'] ), true );
		}
	}
	add_action( 'woocommerce_checkout_create_order_line_item', 'aavni_sp_save_order_item_size', 10, 4 );

	/**
	 * Instant Checkout redirect for "Buy Now" button (cleanly after WooCommerce adds the item to cart).
	 */
	function aavni_sp_instant_checkout_redirect( $url ) {
		if ( ! empty( $_REQUEST['aavni_instant_checkout'] ) && '1' === sanitize_text_field( wp_unslash( $_REQUEST['aavni_instant_checkout'] ) ) ) {
			return wc_get_checkout_url();
		}
		return $url;
	}
	add_filter( 'woocommerce_add_to_cart_redirect', 'aavni_sp_instant_checkout_redirect', 99 );
}
/* ===================== END SIMPLE PRODUCT SIZE SELECTOR ===================== */

/* ==========================================================================
 * AAVNI MODERN SINGLE PRODUCT ENHANCEMENTS — added 2026-12-04
 * Scoped strictly to single product pages (is_product()). Preserves all
 * WooCommerce data, variations, sizes, gallery images, and AJAX cart flow.
 * ========================================================================== */
if ( ! function_exists( 'aavni_sp_luxury_init' ) ) {

	/** Use "Add to Bag" wording cleanly on single product pages. */
	function aavni_sp_add_to_bag_text( $text ) {
		if ( function_exists( 'is_product' ) && is_product() ) {
			return __( 'Add to Bag', 'aavni' );
		}
		return $text;
	}
	add_filter( 'woocommerce_product_single_add_to_cart_text', 'aavni_sp_add_to_bag_text', 20 );

	/** Render wishlist toggle button inside single product actions reusing existing wishlist JS. */
	function aavni_sp_render_wishlist_button() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		?>
		<button type="button"
				class="aavni-wishlist-toggle aavni-sp-wishlist-btn"
				data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
				aria-label="<?php esc_attr_e( 'Add to wishlist', 'aavni' ); ?>"
				title="<?php esc_attr_e( 'Add to Wishlist', 'aavni' ); ?>">
			<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
				<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
			</svg>
		</button>
		<?php
	}
	add_action( 'woocommerce_after_add_to_cart_button', 'aavni_sp_render_wishlist_button', 20 );

	/** Replace default WooCommerce tabs with clean expandable accordions on single product pages. */
	function aavni_sp_replace_tabs_with_accordions() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$priority = has_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs' );
		if ( false !== $priority ) {
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', $priority );
		}
		add_action( 'woocommerce_after_single_product_summary', 'aavni_sp_render_accordions', 10 );
	}
	add_action( 'wp', 'aavni_sp_replace_tabs_with_accordions', 25 );

	/** Helper for accordion SVG chevron icon. */
	function aavni_sp_accordion_chevron() {
		return '<span class="aavni-sp-acc-icon" aria-hidden="true"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></span>';
	}

	/** Render expandable product information accordions using live store & product data. */
	function aavni_sp_render_accordions() {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}

		$review_count = (int) $product->get_review_count();
		$sku          = $product->get_sku();
		$cat_list     = wc_get_product_category_list( $product->get_id(), ', ' );
		$shipping     = function_exists( 'aavni_pp_shipping_rules' ) ? aavni_pp_shipping_rules() : array( 'free_min' => null, 'flat' => null );
		$gateways     = ( function_exists( 'WC' ) && WC()->payment_gateways() ) ? WC()->payment_gateways()->payment_gateways() : array();
		$cod_enabled  = isset( $gateways['cod'] ) && 'yes' === $gateways['cod']->enabled;

		ob_start();
		the_content();
		$description_html = trim( ob_get_clean() );

		ob_start();
		wc_display_product_attributes( $product );
		$attributes_html = trim( ob_get_clean() );
		?>
		<section class="aavni-sp-accordions" id="aavniProductAccordions" aria-label="<?php esc_attr_e( 'Product Details & Policies', 'aavni' ); ?>">

			<!-- 1. Product Description -->
			<details class="aavni-sp-accordion-item" open>
				<summary class="aavni-sp-accordion-trigger">
					<span><?php esc_html_e( 'Product Description', 'aavni' ); ?></span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body">
					<?php if ( '' !== $description_html ) : ?>
						<?php echo $description_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php else : ?>
						<p><?php echo wp_kses_post( $product->get_short_description() ); ?></p>
					<?php endif; ?>
				</div>
			</details>

			<!-- 2. Product Details -->
			<details class="aavni-sp-accordion-item">
				<summary class="aavni-sp-accordion-trigger">
					<span><?php esc_html_e( 'Product Details', 'aavni' ); ?></span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body">
					<dl class="aavni-sp-details-list">
						<?php if ( '' !== $sku ) : ?>
							<div class="aavni-sp-detail-row">
								<dt><?php esc_html_e( 'SKU', 'aavni' ); ?></dt>
								<dd><?php echo esc_html( $sku ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $cat_list ) ) : ?>
							<div class="aavni-sp-detail-row">
								<dt><?php esc_html_e( 'Category', 'aavni' ); ?></dt>
								<dd><?php echo wp_kses_post( $cat_list ); ?></dd>
							</div>
						<?php endif; ?>
						<div class="aavni-sp-detail-row">
							<dt><?php esc_html_e( 'Brand', 'aavni' ); ?></dt>
							<dd><?php esc_html_e( 'AAVNI (Crafted in Jaipur, India)', 'aavni' ); ?></dd>
						</div>
						<div class="aavni-sp-detail-row">
							<dt><?php esc_html_e( 'Care', 'aavni' ); ?></dt>
							<dd><?php esc_html_e( 'Gentle hand wash or mild machine wash in cold water; dry inside out in shade.', 'aavni' ); ?></dd>
						</div>
					</dl>
					<?php if ( '' !== $attributes_html ) : ?>
						<div class="aavni-sp-wc-attributes">
							<?php echo $attributes_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			</details>

			<!-- 3. Size & Fit -->
			<details class="aavni-sp-accordion-item">
				<summary class="aavni-sp-accordion-trigger">
					<span><?php esc_html_e( 'Size & Fit', 'aavni' ); ?></span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body">
					<p class="aavni-sp-acc-lead"><?php esc_html_e( 'All garment measurements are in inches. Pure cotton pieces are tailored with relaxed ease for everyday comfort.', 'aavni' ); ?></p>
					<div class="aavni-sp-acc-table-wrap">
						<table class="aavni-size-table aavni-sp-size-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Size', 'aavni' ); ?></th>
									<th><?php esc_html_e( 'Bust (in)', 'aavni' ); ?></th>
									<th><?php esc_html_e( 'Waist (in)', 'aavni' ); ?></th>
									<th><?php esc_html_e( 'Hip (in)', 'aavni' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<tr><td><strong>XS (34)</strong></td><td>34"</td><td>30"</td><td>38"</td></tr>
								<tr><td><strong>S (36)</strong></td><td>36"</td><td>32"</td><td>40"</td></tr>
								<tr><td><strong>M (38)</strong></td><td>38"</td><td>34"</td><td>42"</td></tr>
								<tr><td><strong>L (40)</strong></td><td>40"</td><td>36"</td><td>44"</td></tr>
								<tr><td><strong>XL (42)</strong></td><td>42"</td><td>38"</td><td>46"</td></tr>
								<tr><td><strong>XXL (44)</strong></td><td>44"</td><td>40"</td><td>48"</td></tr>
							</tbody>
						</table>
					</div>
					<div class="aavni-sp-acc-action-row">
						<a href="#" class="aavni-size-guide-toggle aavni-sp-acc-link"><?php esc_html_e( 'Open Complete Size Guide', 'aavni' ); ?></a>
					</div>
				</div>
			</details>

			<!-- 4. Shipping & Delivery -->
			<details class="aavni-sp-accordion-item">
				<summary class="aavni-sp-accordion-trigger">
					<span><?php esc_html_e( 'Shipping & Delivery', 'aavni' ); ?></span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body">
					<ul class="aavni-sp-policy-list">
						<?php if ( null !== $shipping['free_min'] && $shipping['free_min'] > 0 && function_exists( 'aavni_pp_money' ) ) : ?>
							<li>
								<strong><?php esc_html_e( 'Delivery Charges:', 'aavni' ); ?></strong>
								<?php
								printf(
									esc_html__( 'Free delivery on orders of %s and above.', 'aavni' ),
									esc_html( aavni_pp_money( $shipping['free_min'] ) )
								);
								if ( is_numeric( $shipping['flat'] ) && (float) $shipping['flat'] > 0 ) {
									echo ' ' . sprintf(
										esc_html__( 'A %s delivery charge applies below that.', 'aavni' ),
										esc_html( aavni_pp_money( $shipping['flat'] ) )
									);
								}
								?>
							</li>
						<?php endif; ?>
						<li><strong><?php esc_html_e( 'Dispatch:', 'aavni' ); ?></strong> <?php esc_html_e( 'Orders are typically dispatched within 24–48 business hours with tracking shared via SMS & Email.', 'aavni' ); ?></li>
						<li><strong><?php esc_html_e( 'Estimated Delivery:', 'aavni' ); ?></strong> <?php esc_html_e( '3 to 5 business days depending on serviceable PIN code.', 'aavni' ); ?></li>
						<?php if ( $cod_enabled ) : ?>
							<li><strong><?php esc_html_e( 'Payment:', 'aavni' ); ?></strong> <?php esc_html_e( 'Cash on Delivery (COD), UPI, Cards & NetBanking available at checkout.', 'aavni' ); ?></li>
						<?php endif; ?>
					</ul>
					<div class="aavni-sp-acc-action-row">
						<a href="<?php echo esc_url( home_url( '/shipping-policy/' ) ); ?>" class="aavni-sp-acc-link"><?php esc_html_e( 'View Full Shipping Policy', 'aavni' ); ?></a>
					</div>
				</div>
			</details>

			<!-- 5. Returns & Exchange -->
			<details class="aavni-sp-accordion-item">
				<summary class="aavni-sp-accordion-trigger">
					<span><?php esc_html_e( 'Returns & Exchange', 'aavni' ); ?></span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body">
					<ul class="aavni-sp-policy-list">
						<li><strong><?php esc_html_e( 'Easy 7-Day Exchange:', 'aavni' ); ?></strong> <?php esc_html_e( 'We offer a hassle-free 7-day exchange policy for size mismatches or defects.', 'aavni' ); ?></li>
						<li><strong><?php esc_html_e( 'Condition:', 'aavni' ); ?></strong> <?php esc_html_e( 'Items must remain unused, unwashed, with original tags and packaging intact.', 'aavni' ); ?></li>
						<li><strong><?php esc_html_e( 'Support:', 'aavni' ); ?></strong> <?php printf( esc_html__( 'Email %s with your Order ID to initiate an exchange.', 'aavni' ), esc_html( function_exists( 'aavni_get_support_email' ) ? aavni_get_support_email() : 'care@aavniclothing.com' ) ); ?></li>
					</ul>
					<div class="aavni-sp-acc-action-row">
						<a href="<?php echo esc_url( home_url( '/refund_returns/' ) ); ?>" class="aavni-sp-acc-link"><?php esc_html_e( 'View Returns & Exchange Details', 'aavni' ); ?></a>
					</div>
				</div>
			</details>

			<?php if ( comments_open() || $review_count > 0 ) : ?>
			<!-- 6. Customer Reviews (Preserves real WooCommerce review form & existing reviews) -->
			<details class="aavni-sp-accordion-item" id="aavniReviewsAccordion"<?php echo $review_count > 0 ? ' open' : ''; ?>>
				<summary class="aavni-sp-accordion-trigger">
					<span>
						<?php
						printf(
							/* translators: %d: review count */
							esc_html__( 'Customer Reviews (%d)', 'aavni' ),
							$review_count
						);
						?>
					</span>
					<?php echo aavni_sp_accordion_chevron(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</summary>
				<div class="aavni-sp-accordion-body aavni-sp-reviews-body">
					<?php comments_template(); ?>
				</div>
			</details>
			<?php endif; ?>

		</section>
		<?php
	}
}
/* ===================== END MODERN SINGLE PRODUCT ENHANCEMENTS ===================== */
