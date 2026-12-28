# WooCommerce

The integration is optional. It loads only when **Enable WooCommerce** (`phenix_woo_status`) is `on` **and** WooCommerce is active:

```php
phenix_woo_enabled();   // get_option('phenix_woo_status') === 'on' && class_exists('WooCommerce')
```

`phenix_woo_load()` runs on `plugins_loaded` at priority 20, after WooCommerce has loaded, and requires two files. Both also return early when the integration is off.

## `inc/pds-woocommerce.php`

- **`phenix_woocommerce_support()`** enqueues `assets/js/woocommerce.js`, which depends on `phenix`, on the front end and in the editor.
- **`phenix_woocommerce_body_class()`** adds `pds-woocommerce` to `<body>`.

## `inc/woo-functions.php`

| Function | Hook | Does |
|---|---|---|
| `phenix_woo_scripts_optimize()` | `wp_enqueue_scripts` (99) | With `phenix_woo_js` on: deregisters WooCommerce's scripts (cart fragments, zoom, PhotoSwipe, select2, flexslider …) and the generator tag. With `phenix_woo_css` on: dequeues its stylesheets and removes the gallery lightbox support |
| `phenix_get_product_price_data()` | — | Price, sale price and discount data for templates |
| `phenix_woo_products_sorting()` | `pre_get_posts` | Sorting from the URL on product archives |
| `phenix_cart_table_fragment()` | `woocommerce_add_to_cart_fragments` | Refreshes the cart table through fragments |
| `phenix_woocommerce_update_cart()` | `wp_ajax(_nopriv)_phenix_update_cart` (`update_cart` too in the GitHub package) | AJAX cart quantity update |
| `phenix_woo_attributes_select()` | — | Renders variation attribute selects with Phenix classes |
| `phenix_woo_main_query_filter()` | `pre_get_posts` (999) | Shop and product archives use the site's `posts_per_page` |
| `phenix_woo_advanced_filters()` | `pre_get_posts` (998) | Attribute filters (colour, weight, pieces …) from URL parameters on shop and product archives |
| `phenix_is_in_wishlist()` | — | Wishlist check for templates |
| `phenix_get_product_callback()` | `wp_ajax(_nopriv)_phenix_get_product` | Product data for the quick view |

## `src/scripts/integration/woocommerce.ts`

This is built separately into `assets/js/woocommerce.js` with `typescript.webpack.ext.js`. Its imports of the core go through `phenix-stub.ts`, which reads `window.Phenix`; see [TypeScript Runtime](TypeScript-Runtime#extensions-typescriptwebpackextjs). It adds `phenix_add_to_cart`, `phenix_remove_from_cart`, `phenix_toggle_wishlist`, `phenix_quick_view` and `phenix_get_product` to `PhenixElements`.

## Testing

Changes to these files must be tested with WooCommerce active and the option on: the shop, a single product, a variable product, the cart and the mini-cart fragments.
