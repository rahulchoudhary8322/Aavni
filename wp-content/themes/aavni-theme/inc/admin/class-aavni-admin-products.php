<?php
/**
 * AAVNI Catalog & Product Management Hub
 *
 * @package AAVNI
 */

if (!defined('ABSPATH')) {
    exit;
}

class AAVNI_Admin_Products {

    /**
     * Handle Product Actions (Quick Add, Edit, Trash)
     */
    public static function handle_actions() {
        if (!current_user_can('edit_products')) {
            return;
        }

        // Quick Add Product Handler
        if (isset($_POST['aavni_action']) && $_POST['aavni_action'] === 'quick_add_product') {
            check_admin_referer('aavni_quick_add_product_nonce');

            $title = sanitize_text_field($_POST['product_title']);
            $sku = sanitize_text_field($_POST['product_sku']);
            $regular_price = sanitize_text_field($_POST['regular_price']);
            $sale_price = sanitize_text_field($_POST['sale_price']);
            $stock_qty = isset($_POST['stock_qty']) ? intval($_POST['stock_qty']) : 10;
            $category_id = isset($_POST['product_cat']) ? absint($_POST['product_cat']) : 0;
            $tags_input = sanitize_text_field($_POST['product_tags'] ?? '');
            $short_desc = sanitize_textarea_field($_POST['short_description']);
            $desc = wp_kses_post($_POST['product_description'] ?? '');
            $featured_image_id = isset($_POST['featured_image_id']) ? absint($_POST['featured_image_id']) : 0;
            $gallery_ids_raw = sanitize_text_field($_POST['gallery_image_ids'] ?? '');
            $status = isset($_POST['product_status']) && in_array($_POST['product_status'], ['publish', 'draft'], true) ? $_POST['product_status'] : 'publish';

            if (empty($title) || $regular_price === '') {
                wp_die(__('Product Name and Regular Price are required.', 'aavni'));
            }

            if ((float) $regular_price < 0) {
                wp_die(__('Regular price cannot be negative.', 'aavni'));
            }

            if (!empty($sale_price) && (float) $sale_price >= (float) $regular_price) {
                wp_die(__('Sale price must be lower than regular price.', 'aavni'));
            }

            // SKU auto-generation if not supplied by owner
            if (empty($sku)) {
                $sku = self::generate_sku($title, $category_id);
            } else {
                $existing_id = wc_get_product_id_by_sku($sku);
                if ($existing_id) {
                    wp_die(sprintf(__('SKU "%s" is already assigned to Product #%d. Please use a unique SKU.', 'aavni'), esc_html($sku), $existing_id));
                }
            }

            $product = new WC_Product_Simple();
            $product->set_name($title);
            $product->set_status($status);
            $product->set_regular_price($regular_price);
            if (!empty($sale_price) && (float) $sale_price < (float) $regular_price) {
                $product->set_sale_price($sale_price);
                $product->set_price($sale_price);
            } else {
                $product->set_price($regular_price);
            }

            if (!empty($sku)) {
                $product->set_sku($sku);
            }

            $product->set_manage_stock(true);
            $product->set_stock_quantity($stock_qty);
            $product->set_stock_status($stock_qty > 0 ? 'instock' : 'outofstock');
            $product->set_short_description($short_desc);
            $product->set_description($desc);

            if ($category_id > 0) {
                $product->set_category_ids([$category_id]);
            }

            if ($featured_image_id > 0) {
                $product->set_image_id($featured_image_id);
            }

            if (!empty($gallery_ids_raw)) {
                $gallery_ids = array_filter(array_map('absint', explode(',', $gallery_ids_raw)));
                if (!empty($gallery_ids)) {
                    $product->set_gallery_image_ids($gallery_ids);
                }
            }

            $new_product_id = $product->save();

            // Set tags if provided
            if (!empty($tags_input)) {
                $tags_arr = array_filter(array_map('trim', explode(',', $tags_input)));
                if (!empty($tags_arr)) {
                    wp_set_object_terms($new_product_id, $tags_arr, 'product_tag');
                }
            }

            wp_safe_redirect(add_query_arg(['page' => 'aavni-products', 'added' => $new_product_id], admin_url('admin.php')));
            exit;
        }

        // Edit Product Handler
        if (isset($_POST['aavni_action']) && $_POST['aavni_action'] === 'edit_product') {
            check_admin_referer('aavni_edit_product_nonce');

            $product_id = absint($_POST['product_id']);
            $product = wc_get_product($product_id);
            if (!$product) {
                wp_die(__('Invalid product ID specified for editing.', 'aavni'));
            }

            $title = sanitize_text_field($_POST['product_title']);
            $sku = sanitize_text_field($_POST['product_sku']);
            $regular_price = sanitize_text_field($_POST['regular_price']);
            $sale_price = sanitize_text_field($_POST['sale_price']);
            $stock_qty = isset($_POST['stock_qty']) ? intval($_POST['stock_qty']) : 0;
            $stock_status = isset($_POST['stock_status']) && in_array($_POST['stock_status'], ['instock', 'outofstock'], true) ? $_POST['stock_status'] : 'instock';
            $category_id = isset($_POST['product_cat']) ? absint($_POST['product_cat']) : 0;
            $tags_input = sanitize_text_field($_POST['product_tags'] ?? '');
            $short_desc = sanitize_textarea_field($_POST['short_description']);
            $desc = wp_kses_post($_POST['product_description'] ?? '');
            $featured_image_id = isset($_POST['featured_image_id']) ? absint($_POST['featured_image_id']) : 0;
            $gallery_ids_raw = sanitize_text_field($_POST['gallery_image_ids'] ?? '');
            $status = isset($_POST['product_status']) && in_array($_POST['product_status'], ['publish', 'draft'], true) ? $_POST['product_status'] : 'publish';

            if (empty($title) || $regular_price === '') {
                wp_die(__('Product Name and Regular Price are required.', 'aavni'));
            }

            if ((float) $regular_price < 0) {
                wp_die(__('Regular price cannot be negative.', 'aavni'));
            }

            if (!empty($sale_price) && (float) $sale_price >= (float) $regular_price) {
                wp_die(__('Sale price must be lower than regular price.', 'aavni'));
            }

            // SKU validation if provided and changed
            if (!empty($sku)) {
                $existing_id = wc_get_product_id_by_sku($sku);
                if ($existing_id && $existing_id !== $product_id) {
                    wp_die(sprintf(__('SKU "%s" is already assigned to Product #%d. Please use a unique SKU.', 'aavni'), esc_html($sku), $existing_id));
                }
            }

            $product->set_name($title);
            $product->set_status($status);
            $product->set_regular_price($regular_price);
            if (!empty($sale_price) && (float) $sale_price < (float) $regular_price) {
                $product->set_sale_price($sale_price);
                $product->set_price($sale_price);
            } else {
                $product->set_sale_price('');
                $product->set_price($regular_price);
            }

            $product->set_sku($sku);
            $product->set_manage_stock(true);
            $product->set_stock_quantity($stock_qty);
            $product->set_stock_status($stock_status);
            $product->set_short_description($short_desc);
            $product->set_description($desc);

            if ($category_id > 0) {
                $product->set_category_ids([$category_id]);
            } else {
                $product->set_category_ids([]);
            }

            $product->set_image_id($featured_image_id);

            $gallery_ids = array_filter(array_map('absint', explode(',', $gallery_ids_raw)));
            $product->set_gallery_image_ids($gallery_ids);

            $product->save();

            // Tags
            $tags_arr = array_filter(array_map('trim', explode(',', $tags_input)));
            wp_set_object_terms($product_id, $tags_arr, 'product_tag');

            wp_safe_redirect(add_query_arg(['page' => 'aavni-products', 'updated' => $product_id], admin_url('admin.php')));
            exit;
        }

        // Trash Product Handler
        if (isset($_GET['action']) && $_GET['action'] === 'trash' && isset($_GET['product_id'])) {
            $product_id = absint($_GET['product_id']);
            check_admin_referer('aavni_trash_product_' . $product_id);

            wp_trash_post($product_id);

            wp_safe_redirect(add_query_arg(['page' => 'aavni-products', 'trashed' => $product_id], admin_url('admin.php')));
            exit;
        }
    }

    /**
     * Render Catalog & Product Management Screen
     */
    public static function render() {
        if (!current_user_can('edit_products')) {
            wp_die(__('You do not have sufficient permissions to manage store catalog.', 'aavni'));
        }

        $search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
        $cat_filter = isset($_GET['cat']) ? absint($_GET['cat']) : 0;
        $stock_filter = isset($_GET['stock']) ? sanitize_text_field($_GET['stock']) : '';
        $status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $limit = 15;

        $args = [
            'limit'    => $limit,
            'page'     => $paged,
            'paginate' => true,
            'orderby'  => 'date',
            'order'    => 'DESC',
        ];

        if (!empty($status_filter)) {
            $args['status'] = $status_filter;
        }
        if (!empty($stock_filter)) {
            $args['stock_status'] = $stock_filter;
        }
        if ($cat_filter > 0) {
            $term = get_term($cat_filter, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $args['category'] = [$term->slug];
            }
        }
        if (!empty($search)) {
            $args['s'] = $search;
        }

        $results = wc_get_products($args);
        $products = is_object($results) && isset($results->products) ? $results->products : (array) $results;
        $total_products = is_object($results) && isset($results->total) ? $results->total : count($products);
        $total_pages = is_object($results) && isset($results->max_num_pages) ? $results->max_num_pages : 1;

        // Categories list
        $categories = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        ?>
        <div class="wrap aavni-admin-wrap">
            <!-- Header -->
            <div class="aavni-admin-header">
                <div class="aavni-header-title-group">
                    <div class="aavni-header-logo-badge">👗</div>
                    <div>
                        <h1 class="aavni-header-title">Catalog & Product Hub</h1>
                        <p class="aavni-header-subtitle">Manage store catalog, prices, categories, media, inventory stock & storefront visibility</p>
                    </div>
                </div>
                <div class="aavni-header-actions">
                    <button type="button" class="aavni-btn aavni-btn-gold" data-aavni-modal="aavniQuickAddModal">
                        ⚡ Quick Add Product
                    </button>
                    <a href="<?php echo esc_url(admin_url('post-new.php?post_type=product')); ?>" class="aavni-btn aavni-btn-primary">
                        + Full WooCommerce Editor
                    </a>
                </div>
            </div>

            <!-- Submenu Navigation Pills -->
            <?php AAVNI_Admin_Core::render_nav_bar('products'); ?>

            <?php if (isset($_GET['added'])) : ?>
                <div class="notice notice-success is-dismissible" style="margin-bottom:20px;">
                    <p><?php printf(esc_html__('Product #%d created successfully and published to storefront.', 'aavni'), absint($_GET['added'])); ?></p>
                </div>
            <?php elseif (isset($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible" style="margin-bottom:20px;">
                    <p><?php printf(esc_html__('Product #%d updated successfully.', 'aavni'), absint($_GET['updated'])); ?></p>
                </div>
            <?php elseif (isset($_GET['trashed'])) : ?>
                <div class="notice notice-warning is-dismissible" style="margin-bottom:20px;">
                    <p><?php printf(esc_html__('Product #%d moved to trash.', 'aavni'), absint($_GET['trashed'])); ?></p>
                </div>
            <?php endif; ?>

            <!-- Search & Filter Bar -->
            <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="aavni-filter-bar">
                <input type="hidden" name="page" value="aavni-products" />

                <div class="aavni-filter-group">
                    <input type="search" name="search" value="<?php echo esc_attr($search); ?>" placeholder="Search product name or SKU..." style="width:230px;" />

                    <!-- Category Filter -->
                    <select name="cat">
                        <option value="0"><?php esc_html_e('All Categories', 'aavni'); ?></option>
                        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                            <?php foreach ($categories as $cat) : ?>
                                <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected($cat_filter, $cat->term_id); ?>>
                                    <?php echo esc_html($cat->name); ?> (<?php echo esc_html($cat->count); ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>

                    <!-- Stock Status Filter -->
                    <select name="stock">
                        <option value=""><?php esc_html_e('All Stock Statuses', 'aavni'); ?></option>
                        <option value="instock" <?php selected($stock_filter, 'instock'); ?>>In Stock</option>
                        <option value="outofstock" <?php selected($stock_filter, 'outofstock'); ?>>Out of Stock</option>
                    </select>

                    <!-- Status Filter -->
                    <select name="status">
                        <option value=""><?php esc_html_e('All Publication Statuses', 'aavni'); ?></option>
                        <option value="publish" <?php selected($status_filter, 'publish'); ?>>Published</option>
                        <option value="draft" <?php selected($status_filter, 'draft'); ?>>Draft</option>
                    </select>

                    <button type="submit" class="aavni-btn aavni-btn-primary aavni-btn-sm">Filter</button>
                    <?php if ($search || $cat_filter || $stock_filter || $status_filter) : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=aavni-products')); ?>" class="aavni-btn aavni-btn-secondary aavni-btn-sm">Reset</a>
                    <?php endif; ?>
                </div>

                <div style="font-size:13px; color:var(--aavni-admin-muted);">
                    Showing <strong><?php echo esc_html(count($products)); ?></strong> of <strong><?php echo esc_html($total_products); ?></strong> products
                </div>
            </form>

            <!-- Products Table -->
            <div class="aavni-admin-card">
                <div class="aavni-table-wrap">
                    <table class="aavni-admin-table">
                        <thead>
                            <tr>
                                <th style="width:60px;">Image</th>
                                <th>Product Name & Type</th>
                                <th>SKU</th>
                                <th>Price</th>
                                <th>Stock Status & Qty</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($products)) : ?>
                                <?php foreach ($products as $prod) :
                                    $prod_id = $prod->get_id();
                                    $sku = $prod->get_sku() ?: '—';
                                    $price_html = $prod->get_price_html();
                                    $stock_status = $prod->get_stock_status();
                                    $stock_qty = $prod->managing_stock() ? $prod->get_stock_quantity() : 0;
                                    $cats = wc_get_product_category_list($prod_id, ', ');
                                    $cat_ids = $prod->get_category_ids();
                                    $primary_cat = !empty($cat_ids) ? $cat_ids[0] : 0;
                                    $image_id = $prod->get_image_id();
                                    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';
                                    $gallery_ids = $prod->get_gallery_image_ids();
                                    $gallery_urls = [];
                                    if (!empty($gallery_ids)) {
                                        foreach ($gallery_ids as $gid) {
                                            $g_thumb = wp_get_attachment_image_url($gid, 'thumbnail');
                                            if ($g_thumb) {
                                                $gallery_urls[] = $g_thumb;
                                            }
                                        }
                                    }
                                    $gallery_urls_str = implode('|', $gallery_urls);
                                    $tags = wp_get_post_terms($prod_id, 'product_tag', ['fields' => 'names']);
                                    $tags_str = is_array($tags) ? implode(', ', $tags) : '';
                                    $trash_url = wp_nonce_url(admin_url('admin.php?page=aavni-products&action=trash&product_id=' . $prod_id), 'aavni_trash_product_' . $prod_id);
                                ?>
                                    <tr>
                                        <!-- Thumbnail -->
                                        <td>
                                            <img src="<?php echo esc_url($image_url ?: wc_placeholder_img_src()); ?>" alt="" style="width:48px; height:58px; object-fit:cover; border-radius:4px; border:1px solid #eee;" />
                                        </td>

                                        <!-- Product Name -->
                                        <td>
                                            <strong>
                                                <a href="<?php echo esc_url(admin_url('post.php?post=' . $prod_id . '&action=edit')); ?>" style="color:var(--aavni-admin-dark); text-decoration:none;">
                                                    <?php echo esc_html($prod->get_name()); ?>
                                                </a>
                                            </strong>
                                            <div style="font-size:11.5px; color:#888;">
                                                ID: #<?php echo esc_html($prod_id); ?> &bull; Type: <?php echo esc_html(ucfirst($prod->get_type())); ?>
                                            </div>

                                            <!-- Hidden description containers for safe JS extraction -->
                                            <div id="prod_short_desc_<?php echo $prod_id; ?>" style="display:none;"><?php echo esc_html($prod->get_short_description()); ?></div>
                                            <div id="prod_desc_<?php echo $prod_id; ?>" style="display:none;"><?php echo esc_html($prod->get_description()); ?></div>
                                        </td>

                                        <!-- SKU -->
                                        <td>
                                            <code><?php echo esc_html($sku); ?></code>
                                        </td>

                                        <!-- Price -->
                                        <td>
                                            <strong><?php echo wp_kses_post($price_html); ?></strong>
                                        </td>

                                        <!-- Stock Status & Quantity -->
                                        <td>
                                            <?php if ($stock_status === 'instock') : ?>
                                                <span class="aavni-badge aavni-badge-delivered">In Stock</span>
                                                <span style="font-size:12px; font-weight:600; margin-left:4px;">(<?php echo esc_html($stock_qty); ?>)</span>
                                            <?php else : ?>
                                                <span class="aavni-badge aavni-badge-cancelled">Out of Stock</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- Categories -->
                                        <td style="font-size:12.5px; color:var(--aavni-admin-muted);">
                                            <?php echo wp_kses_post($cats ?: 'Uncategorized'); ?>
                                        </td>

                                        <!-- Publication Status -->
                                        <td>
                                            <span class="aavni-badge aavni-badge-<?php echo $prod->get_status() === 'publish' ? 'confirmed' : 'low'; ?>">
                                                <?php echo esc_html(ucfirst($prod->get_status())); ?>
                                            </span>
                                        </td>

                                        <!-- Actions -->
                                        <td style="text-align:right; white-space:nowrap;">
                                            <a href="<?php echo esc_url($prod->get_permalink()); ?>" target="_blank" class="aavni-btn aavni-btn-sm aavni-btn-secondary" title="View on Storefront">
                                                👁️
                                            </a>
                                            <button type="button" 
                                                    class="aavni-btn aavni-btn-sm aavni-btn-primary aavni-trigger-edit-product"
                                                    data-id="<?php echo esc_attr($prod_id); ?>"
                                                    data-name="<?php echo esc_attr($prod->get_name()); ?>"
                                                    data-sku="<?php echo esc_attr($prod->get_sku()); ?>"
                                                    data-regular-price="<?php echo esc_attr($prod->get_regular_price()); ?>"
                                                    data-sale-price="<?php echo esc_attr($prod->get_sale_price()); ?>"
                                                    data-stock="<?php echo esc_attr($stock_qty); ?>"
                                                    data-stock-status="<?php echo esc_attr($stock_status); ?>"
                                                    data-cat="<?php echo esc_attr($primary_cat); ?>"
                                                    data-tags="<?php echo esc_attr($tags_str); ?>"
                                                    data-status="<?php echo esc_attr($prod->get_status()); ?>"
                                                    data-image-id="<?php echo esc_attr($image_id); ?>"
                                                    data-image-url="<?php echo esc_url($image_url); ?>"
                                                    data-gallery-ids="<?php echo esc_attr(implode(',', $gallery_ids)); ?>"
                                                    data-gallery-urls="<?php echo esc_attr($gallery_urls_str); ?>"
                                                    title="Quick Edit Product">
                                                ✏️ Edit
                                            </button>
                                            <a href="<?php echo esc_url($trash_url); ?>" onclick="return confirm('Move this product to trash? Historical order items will be preserved.');" class="aavni-btn aavni-btn-sm aavni-btn-danger" title="Trash Product">
                                                🗑️
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <tr>
                                    <td colspan="8" style="text-align:center; padding:36px; color:#888;">
                                        No products found matching the criteria.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1) : ?>
                    <div style="padding:16px 24px; display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--aavni-admin-border);">
                        <span style="font-size:13px; color:#888;">Page <?php echo esc_html($paged); ?> of <?php echo esc_html($total_pages); ?></span>
                        <div style="display:flex; gap:6px;">
                            <?php for ($i = 1; $i <= $total_pages; $i++) : ?>
                                <a href="<?php echo esc_url(add_query_arg('paged', $i)); ?>" class="aavni-btn aavni-btn-sm <?php echo $paged === $i ? 'aavni-btn-primary' : 'aavni-btn-secondary'; ?>">
                                    <?php echo esc_html($i); ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick Add Product Modal -->
            <div id="aavniQuickAddModal" class="aavni-modal-overlay">
                <div class="aavni-modal-box" style="max-width:680px; max-height:90vh; overflow-y:auto;">
                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=aavni-products')); ?>">
                        <?php wp_nonce_field('aavni_quick_add_product_nonce'); ?>
                        <input type="hidden" name="aavni_action" value="quick_add_product" />
                        <input type="hidden" name="featured_image_id" id="qa_featured_image_id" value="" />
                        <input type="hidden" name="gallery_image_ids" id="qa_gallery_image_ids" value="" />

                        <div class="aavni-modal-header">
                            <h3 class="aavni-modal-title">⚡ Quick Add Product to Storefront</h3>
                            <button type="button" class="aavni-modal-close" data-aavni-dismiss="modal">&times;</button>
                        </div>

                        <div class="aavni-modal-body">
                            <p style="margin-top:0; font-size:13px; color:var(--aavni-admin-muted);">
                                Creates a real WooCommerce product that will immediately appear on the shop, categories, search, cart, and checkout.
                            </p>

                            <p>
                                <label for="qa_title"><strong>Product Title *:</strong></label><br>
                                <input type="text" name="product_title" id="qa_title" required placeholder="e.g. AAVNI Golden Radiance Embroidered Silk Kurti" style="width:100%; margin-top:6px;" />
                            </p>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <label for="qa_sku"><strong>SKU:</strong></label>
                                        <button type="button" id="qa_btn_generate_sku" style="background:none; border:none; color:#A85A48; font-size:11px; font-weight:700; cursor:pointer; padding:0; text-decoration:underline;">⚡ Auto Generate</button>
                                    </div>
                                    <input type="text" name="product_sku" id="qa_sku" placeholder="Auto-generated if empty (e.g. AAV-LK-010)" style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <label for="qa_cat"><strong>Category:</strong></label>
                                        <button type="button" class="aavni-btn-toggle-add-cat" data-target="qa_inline_add_cat" style="background:none; border:none; color:#A85A48; font-size:11px; font-weight:700; cursor:pointer; padding:0; text-decoration:underline;">+ Add New</button>
                                    </div>
                                    <select name="product_cat" id="qa_cat" class="aavni-cat-dropdown" style="width:100%; margin-top:6px;">
                                        <option value="0">Select Category...</option>
                                        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                                            <?php foreach ($categories as $cat) : ?>
                                                <option value="<?php echo esc_attr($cat->term_id); ?>" data-slug="<?php echo esc_attr($cat->slug); ?>"><?php echo esc_html($cat->name); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <!-- Inline Add Category Box -->
                                    <div id="qa_inline_add_cat" class="aavni-inline-add-cat-wrap" style="display:none; margin-top:8px; padding:10px 12px; background:#FAF8F5; border:1px solid #EAE5DE; border-radius:8px;">
                                        <div style="display:flex; gap:6px;">
                                            <input type="text" class="aavni-new-cat-name-input" placeholder="New Category Name..." style="flex:1; font-size:12px; padding:6px 10px; border:1px solid #D1C7BD; border-radius:5px;" />
                                            <button type="button" class="aavni-btn aavni-btn-primary aavni-btn-sm aavni-btn-save-new-cat" style="padding:6px 12px; font-size:12px;">Add</button>
                                            <button type="button" class="aavni-btn aavni-btn-secondary aavni-btn-sm aavni-btn-cancel-new-cat" style="padding:6px 8px; font-size:12px;">✕</button>
                                        </div>
                                        <div class="aavni-inline-cat-msg" style="font-size:11px; margin-top:4px; display:none;"></div>
                                    </div>
                                </div>
                            </div>

                            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; margin-top:12px;">
                                <div>
                                    <label for="qa_reg_price"><strong>Regular Price (₹) *:</strong></label><br>
                                    <input type="number" step="1" min="0" name="regular_price" id="qa_reg_price" required placeholder="e.g. 1299" style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <label for="qa_sale_price"><strong>Sale Price (₹):</strong></label><br>
                                    <input type="number" step="1" min="0" name="sale_price" id="qa_sale_price" placeholder="e.g. 899" style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <label for="qa_stock"><strong>Stock Qty:</strong></label><br>
                                    <input type="number" step="1" min="0" name="stock_qty" id="qa_stock" value="15" style="width:100%; margin-top:6px;" />
                                </div>
                            </div>

                            <!-- Structured Product Photos Section: 1 Main Photo + 4 Gallery Photos -->
                            <div style="margin-top:16px; padding:16px; background:#FAF8F5; border-radius:10px; border:1px solid #EAE5DE;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid #EAE5DE; padding-bottom:8px;">
                                    <div style="font-size:13.5px; font-weight:700; color:#2C1810;">
                                        📸 Product Photos <span style="font-weight:normal; color:#6B7280; font-size:12px;">(1 Main Photo + 4 Gallery Photos)</span>
                                    </div>
                                    <div style="font-size:11.5px; color:#888;">
                                        Formats: JPG, PNG, WEBP (Any resolution)
                                    </div>
                                </div>

                                <div style="display:grid; grid-template-columns: 140px 1fr; gap:16px; align-items:start;">
                                    <!-- 1. MAIN FEATURED PHOTO -->
                                    <div style="border-right:1px solid #EAE5DE; padding-right:16px;">
                                        <div style="font-size:11.5px; font-weight:700; color:#A85A48; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                                            ⭐ Main Photo
                                        </div>
                                        <div id="qa_image_preview" style="width:120px; height:150px; background:#fff; border-radius:8px; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden; border:2px dashed #D1C7BD; position:relative; cursor:pointer;" title="Click to upload main photo">
                                            <span style="font-size:26px;">📷</span>
                                            <span style="font-size:11px; color:#888; margin-top:4px; font-weight:600;">Main Photo</span>
                                            <span style="font-size:9.5px; color:#aaa;">(Click to browse)</span>
                                        </div>
                                        <input type="file" id="qa_direct_image_file" accept="image/*" style="display:none;">
                                        <div style="margin-top:8px; display:flex; gap:4px; flex-direction:column;">
                                            <div style="display:flex; gap:4px;">
                                                <label class="aavni-btn aavni-btn-sm" style="padding:4px 6px; font-size:11px; background:var(--aavni-admin-accent, #A85A48); color:#fff; flex:1; text-align:center; cursor:pointer; margin:0;">
                                                    <span>📁 Upload</span>
                                                    <input type="file" id="qa_btn_direct_image_file" accept="image/*" style="display:none;">
                                                </label>
                                                <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-secondary" id="qa_select_image_btn" style="padding:4px 6px; font-size:11px; flex:1;">Media Lib</button>
                                            </div>
                                            <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-danger" id="qa_remove_image_btn" style="padding:4px 6px; font-size:11px; display:none; width:100%;">Remove</button>
                                        </div>
                                        <div id="qa_image_upload_status" style="font-size:11px; font-weight:600; color:#047857; margin-top:4px; display:none;"></div>
                                    </div>

                                    <!-- 2. 4 GALLERY PHOTOS -->
                                    <div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                            <div style="font-size:11.5px; font-weight:700; color:#4B5563; text-transform:uppercase; letter-spacing:0.5px;">
                                                🖼️ 4 Gallery Photos <span style="font-weight:normal; text-transform:none; font-size:11px; color:#888;">(Angles, Close-up, Back)</span>
                                            </div>
                                            <div style="display:flex; gap:6px;">
                                                <label class="aavni-btn aavni-btn-sm" style="background:#4B5563; color:#FFF; margin:0; cursor:pointer; font-weight:600; padding:4px 10px; font-size:11px; display:inline-flex; align-items:center; gap:4px;">
                                                    <span>📁 Upload 4 Photos</span>
                                                    <input type="file" id="qa_direct_gallery_file" accept="image/*" multiple style="display:none;">
                                                </label>
                                                <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-secondary" id="qa_select_gallery_btn" style="padding:4px 10px; font-size:11px;">Media Library</button>
                                            </div>
                                        </div>
                                        <div id="qa_gallery_upload_status" style="font-size:11px; font-weight:600; color:#047857; margin-bottom:6px; display:none;"></div>

                                        <!-- 4 Gallery Slots Grid -->
                                        <div id="qa_gallery_slots" style="display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;">
                                            <!-- Dynamically populated 4 slots -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <p style="margin-top:14px;">
                                <label for="qa_tags"><strong>Tags (comma separated):</strong></label><br>
                                <input type="text" name="product_tags" id="qa_tags" placeholder="e.g. Silk, Embroidered, Festive, Kurti" style="width:100%; margin-top:6px;" />
                            </p>

                            <p>
                                <label for="qa_desc"><strong>Short Description / Highlights:</strong></label><br>
                                <textarea name="short_description" id="qa_desc" rows="2" placeholder="Handcrafted with pure cotton fabric, artisanal embroidery, lightweight and breathable..." style="width:100%; margin-top:6px; border:1px solid var(--aavni-admin-border); border-radius:6px; padding:8px;"></textarea>
                            </p>

                            <p>
                                <label for="qa_full_desc"><strong>Full Description:</strong></label><br>
                                <textarea name="product_description" id="qa_full_desc" rows="3" placeholder="Detailed product story, fabric composition, wash care instructions..." style="width:100%; margin-top:6px; border:1px solid var(--aavni-admin-border); border-radius:6px; padding:8px;"></textarea>
                            </p>

                            <p>
                                <label for="qa_status"><strong>Status:</strong></label><br>
                                <select name="product_status" id="qa_status" style="width:100%; margin-top:6px;">
                                    <option value="publish">Publish Immediately to Storefront</option>
                                    <option value="draft">Save as Draft (Private)</option>
                                </select>
                            </p>
                        </div>

                        <div class="aavni-modal-footer">
                            <button type="button" class="aavni-btn aavni-btn-secondary" data-aavni-dismiss="modal">Cancel</button>
                            <button type="submit" class="aavni-btn aavni-btn-primary">Create & Publish Product</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- In-Place Edit Product Modal -->
            <div id="aavniEditProductModal" class="aavni-modal-overlay">
                <div class="aavni-modal-box" style="max-width:680px; max-height:90vh; overflow-y:auto;">
                    <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=aavni-products')); ?>">
                        <?php wp_nonce_field('aavni_edit_product_nonce'); ?>
                        <input type="hidden" name="aavni_action" value="edit_product" />
                        <input type="hidden" name="product_id" id="edit_product_id" value="" />
                        <input type="hidden" name="featured_image_id" id="edit_featured_image_id" value="" />
                        <input type="hidden" name="gallery_image_ids" id="edit_gallery_image_ids" value="" />

                        <div class="aavni-modal-header">
                            <h3 class="aavni-modal-title">✏️ Edit Product <span id="edit_modal_product_title"></span></h3>
                            <button type="button" class="aavni-modal-close" data-aavni-dismiss="modal">&times;</button>
                        </div>

                        <div class="aavni-modal-body">
                            <p>
                                <label for="edit_title"><strong>Product Title *:</strong></label><br>
                                <input type="text" name="product_title" id="edit_title" required style="width:100%; margin-top:6px;" />
                            </p>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <label for="edit_sku"><strong>SKU:</strong></label>
                                        <button type="button" id="edit_btn_generate_sku" style="background:none; border:none; color:#A85A48; font-size:11px; font-weight:700; cursor:pointer; padding:0; text-decoration:underline;">⚡ Auto Generate</button>
                                    </div>
                                    <input type="text" name="product_sku" id="edit_sku" style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <div style="display:flex; justify-content:space-between; align-items:center;">
                                        <label for="edit_cat"><strong>Category:</strong></label>
                                        <button type="button" class="aavni-btn-toggle-add-cat" data-target="edit_inline_add_cat" style="background:none; border:none; color:#A85A48; font-size:11px; font-weight:700; cursor:pointer; padding:0; text-decoration:underline;">+ Add New</button>
                                    </div>
                                    <select name="product_cat" id="edit_cat" class="aavni-cat-dropdown" style="width:100%; margin-top:6px;">
                                        <option value="0">Select Category...</option>
                                        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                                            <?php foreach ($categories as $cat) : ?>
                                                <option value="<?php echo esc_attr($cat->term_id); ?>" data-slug="<?php echo esc_attr($cat->slug); ?>"><?php echo esc_html($cat->name); ?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <!-- Inline Add Category Box -->
                                    <div id="edit_inline_add_cat" class="aavni-inline-add-cat-wrap" style="display:none; margin-top:8px; padding:10px 12px; background:#FAF8F5; border:1px solid #EAE5DE; border-radius:8px;">
                                        <div style="display:flex; gap:6px;">
                                            <input type="text" class="aavni-new-cat-name-input" placeholder="New Category Name..." style="flex:1; font-size:12px; padding:6px 10px; border:1px solid #D1C7BD; border-radius:5px;" />
                                            <button type="button" class="aavni-btn aavni-btn-primary aavni-btn-sm aavni-btn-save-new-cat" style="padding:6px 12px; font-size:12px;">Add</button>
                                            <button type="button" class="aavni-btn aavni-btn-secondary aavni-btn-sm aavni-btn-cancel-new-cat" style="padding:6px 8px; font-size:12px;">✕</button>
                                        </div>
                                        <div class="aavni-inline-cat-msg" style="font-size:11px; margin-top:4px; display:none;"></div>
                                    </div>
                                </div>
                            </div>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:12px;">
                                <div>
                                    <label for="edit_reg_price"><strong>Regular Price (₹) *:</strong></label><br>
                                    <input type="number" step="1" min="0" name="regular_price" id="edit_reg_price" required style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <label for="edit_sale_price"><strong>Sale Price (₹):</strong></label><br>
                                    <input type="number" step="1" min="0" name="sale_price" id="edit_sale_price" style="width:100%; margin-top:6px;" />
                                </div>
                            </div>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-top:12px;">
                                <div>
                                    <label for="edit_stock"><strong>Stock Quantity:</strong></label><br>
                                    <input type="number" step="1" min="0" name="stock_qty" id="edit_stock" style="width:100%; margin-top:6px;" />
                                </div>
                                <div>
                                    <label for="edit_stock_status"><strong>Stock Status:</strong></label><br>
                                    <select name="stock_status" id="edit_stock_status" style="width:100%; margin-top:6px;">
                                        <option value="instock">In Stock</option>
                                        <option value="outofstock">Out of Stock</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Structured Product Photos Section: 1 Main Photo + 4 Gallery Photos -->
                            <div style="margin-top:16px; padding:16px; background:#FAF8F5; border-radius:10px; border:1px solid #EAE5DE;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid #EAE5DE; padding-bottom:8px;">
                                    <div style="font-size:13.5px; font-weight:700; color:#2C1810;">
                                        📸 Product Photos <span style="font-weight:normal; color:#6B7280; font-size:12px;">(1 Main Photo + 4 Gallery Photos)</span>
                                    </div>
                                    <div style="font-size:11.5px; color:#888;">
                                        Formats: JPG, PNG, WEBP (Any resolution)
                                    </div>
                                </div>

                                <div style="display:grid; grid-template-columns: 140px 1fr; gap:16px; align-items:start;">
                                    <!-- 1. MAIN FEATURED PHOTO -->
                                    <div style="border-right:1px solid #EAE5DE; padding-right:16px;">
                                        <div style="font-size:11.5px; font-weight:700; color:#A85A48; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:6px;">
                                            ⭐ Main Photo
                                        </div>
                                        <div id="edit_image_preview" style="width:120px; height:150px; background:#fff; border-radius:8px; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden; border:2px dashed #D1C7BD; position:relative; cursor:pointer;" title="Click to change main photo">
                                            <span style="font-size:26px;">📷</span>
                                            <span style="font-size:11px; color:#888; margin-top:4px; font-weight:600;">Main Photo</span>
                                            <span style="font-size:9.5px; color:#aaa;">(Click to browse)</span>
                                        </div>
                                        <input type="file" id="edit_direct_image_file" accept="image/*" style="display:none;">
                                        <div style="margin-top:8px; display:flex; gap:4px; flex-direction:column;">
                                            <div style="display:flex; gap:4px;">
                                                <label class="aavni-btn aavni-btn-sm" style="padding:4px 6px; font-size:11px; background:var(--aavni-admin-accent, #A85A48); color:#fff; flex:1; text-align:center; cursor:pointer; margin:0;">
                                                    <span>📁 Upload</span>
                                                    <input type="file" id="edit_btn_direct_image_file" accept="image/*" style="display:none;">
                                                </label>
                                                <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-secondary" id="edit_select_image_btn" style="padding:4px 6px; font-size:11px; flex:1;">Media Lib</button>
                                            </div>
                                            <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-danger" id="edit_remove_image_btn" style="padding:4px 6px; font-size:11px; display:none; width:100%;">Remove</button>
                                        </div>
                                        <div id="edit_image_upload_status" style="font-size:11px; font-weight:600; color:#047857; margin-top:4px; display:none;"></div>
                                    </div>

                                    <!-- 2. 4 GALLERY PHOTOS -->
                                    <div>
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                            <div style="font-size:11.5px; font-weight:700; color:#4B5563; text-transform:uppercase; letter-spacing:0.5px;">
                                                🖼️ 4 Gallery Photos <span style="font-weight:normal; text-transform:none; font-size:11px; color:#888;">(Angles, Close-up, Back)</span>
                                            </div>
                                            <div style="display:flex; gap:6px;">
                                                <label class="aavni-btn aavni-btn-sm" style="background:#4B5563; color:#FFF; margin:0; cursor:pointer; font-weight:600; padding:4px 10px; font-size:11px; display:inline-flex; align-items:center; gap:4px;">
                                                    <span>📁 Upload 4 Photos</span>
                                                    <input type="file" id="edit_direct_gallery_file" accept="image/*" multiple style="display:none;">
                                                </label>
                                                <button type="button" class="aavni-btn aavni-btn-sm aavni-btn-secondary" id="edit_select_gallery_btn" style="padding:4px 10px; font-size:11px;">Media Library</button>
                                            </div>
                                        </div>
                                        <div id="edit_gallery_upload_status" style="font-size:11px; font-weight:600; color:#047857; margin-bottom:6px; display:none;"></div>

                                        <!-- 4 Gallery Slots Grid -->
                                        <div id="edit_gallery_slots" style="display:grid; grid-template-columns: repeat(4, 1fr); gap:10px;">
                                            <!-- Dynamically populated 4 slots -->
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <p style="margin-top:14px;">
                                <label for="edit_tags"><strong>Tags (comma separated):</strong></label><br>
                                <input type="text" name="product_tags" id="edit_tags" style="width:100%; margin-top:6px;" />
                            </p>

                            <p>
                                <label for="edit_short_desc"><strong>Short Description:</strong></label><br>
                                <textarea name="short_description" id="edit_short_desc" rows="2" style="width:100%; margin-top:6px; border:1px solid var(--aavni-admin-border); border-radius:6px; padding:8px;"></textarea>
                            </p>

                            <p>
                                <label for="edit_full_desc"><strong>Full Description:</strong></label><br>
                                <textarea name="product_description" id="edit_full_desc" rows="3" style="width:100%; margin-top:6px; border:1px solid var(--aavni-admin-border); border-radius:6px; padding:8px;"></textarea>
                            </p>

                            <p>
                                <label for="edit_status"><strong>Status:</strong></label><br>
                                <select name="product_status" id="edit_status" style="width:100%; margin-top:6px;">
                                    <option value="publish">Published</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </p>
                        </div>

                        <div class="aavni-modal-footer">
                            <button type="button" class="aavni-btn aavni-btn-secondary" data-aavni-dismiss="modal">Cancel</button>
                            <button type="submit" class="aavni-btn aavni-btn-primary">Save Product Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Helper: Generate a unique SKU according to category and title
     */
    public static function generate_sku($title = '', $category_id = 0) {
        $prefix = 'AAV';
        $cat_code = 'GEN';

        if ($category_id > 0) {
            $term = get_term($category_id, 'product_cat');
            if ($term && !is_wp_error($term)) {
                $slug = strtolower($term->slug);
                if (strpos($slug, 'long') !== false) {
                    $cat_code = 'LK';
                } elseif (strpos($slug, 'short') !== false) {
                    $cat_code = 'SK';
                } elseif (strpos($slug, 'top') !== false) {
                    $cat_code = 'TOP';
                } elseif (strpos($slug, 'night') !== false) {
                    $cat_code = 'NGT';
                } elseif (strpos($slug, 'cort') !== false || strpos($slug, 'coord') !== false) {
                    $cat_code = 'CS';
                } else {
                    $words = preg_split('/[^a-zA-Z0-9]+/', $term->name);
                    $abbr = '';
                    foreach ($words as $w) {
                        if (!empty($w)) $abbr .= strtoupper(substr($w, 0, 1));
                    }
                    $cat_code = !empty($abbr) ? substr($abbr, 0, 4) : 'CAT';
                }
            }
        } elseif (!empty($title)) {
            $lt = strtolower($title);
            if (strpos($lt, 'long kurti') !== false) {
                $cat_code = 'LK';
            } elseif (strpos($lt, 'short kurti') !== false) {
                $cat_code = 'SK';
            } elseif (strpos($lt, 'top') !== false) {
                $cat_code = 'TOP';
            } elseif (strpos($lt, 'night') !== false) {
                $cat_code = 'NGT';
            }
        }

        // Find highest sequence number among existing products
        global $wpdb;
        $max_id = $wpdb->get_var("SELECT MAX(ID) FROM {$wpdb->posts} WHERE post_type = 'product'") ?: 100;
        $seq = $max_id + 1;
        $candidate = sprintf('%s-%s-%03d', $prefix, $cat_code, $seq);

        $attempt = 0;
        while (wc_get_product_id_by_sku($candidate) && $attempt < 50) {
            $seq++;
            $candidate = sprintf('%s-%s-%03d', $prefix, $cat_code, $seq);
            $attempt++;
        }

        return $candidate;
    }

    /**
     * AJAX: Add New Category on-the-fly
     */
    public static function ajax_add_category() {
        check_ajax_referer('aavni_admin_quick_stock', 'nonce');

        if (!current_user_can('manage_product_terms') && !current_user_can('edit_products')) {
            wp_send_json_error(['message' => 'Permission denied.']);
        }

        $name = isset($_POST['cat_name']) ? sanitize_text_field($_POST['cat_name']) : '';
        if (empty($name)) {
            wp_send_json_error(['message' => 'Category name cannot be empty.']);
        }

        $existing = term_exists($name, 'product_cat');
        if ($existing) {
            $term_id = is_array($existing) ? $existing['term_id'] : $existing;
            $term = get_term($term_id, 'product_cat');
            wp_send_json_success([
                'term_id' => $term_id,
                'name'    => $term->name,
                'slug'    => $term->slug,
                'exists'  => true,
                'message' => 'Category already exists, selected automatically.'
            ]);
        }

        $result = wp_insert_term($name, 'product_cat');
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }

        $term = get_term($result['term_id'], 'product_cat');
        wp_send_json_success([
            'term_id' => $term->term_id,
            'name'    => $term->name,
            'slug'    => $term->slug,
            'message' => 'Category added successfully!'
        ]);
    }

    /**
     * AJAX: Generate SKU suggestion
     */
    public static function ajax_generate_sku() {
        check_ajax_referer('aavni_admin_quick_stock', 'nonce');

        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $category_id = isset($_POST['category_id']) ? absint($_POST['category_id']) : 0;

        $sku = self::generate_sku($title, $category_id);
        wp_send_json_success(['sku' => $sku]);
    }
}
