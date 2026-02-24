=== Plan Set for WooCommerce ===
Contributors: flavflavor
Tags: woocommerce, import, export, products, blueprint
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.0
WC requires at least: 9.0
WC tested up to: 10.5
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Import and export WooCommerce store content using a portable JSON format. Products, categories, attributes, coupons, and more.

== Description ==

**Plan Set** fills the content gap in WooCommerce store provisioning. While [WooCommerce Blueprint](https://developer.woocommerce.com/docs/woocommerce-blueprint/) handles store *configuration* (settings, plugins, themes), Plan Set handles store *content* — products, categories, attributes, coupons, reviews, and more.

Together they form a complete store provisioning system. The JSON format is AI-friendly — an AI conversation can generate a Plan Set file that creates an entire product catalog in one click.

### Features

- **Full product support**: Simple, variable (with inline variations), grouped, external, and downloadable products
- **Complete taxonomy support**: Attributes with terms, categories with hierarchy and images, tags, shipping classes
- **Reviews and coupons**: Import/export product reviews and coupon codes
- **Three import modes**: Merge (update + create), Replace (clean slate), Create Only (skip existing)
- **Ref system**: Products reference each other by portable ref strings, not database IDs
- **Image handling**: Sideloads images from URLs with deduplication (won't re-download the same image)
- **WooCommerce Blueprint integration**: When Blueprint is active, Plan Set steps appear in Blueprint's UI
- **WP-CLI support**: `wp planset import`, `wp planset export`, `wp planset validate`
- **Progress tracking**: Real-time progress bar in the admin UI
- **Schema validation**: JSON files are validated against a strict schema before import

### How It Works

1. **Export** your store's products, categories, and other content to a `.json` file
2. **Share** the file, version control it, or generate it with AI
3. **Import** into any WooCommerce store — Plan Set handles the rest

### JSON Format

```json
{
  "version": "1.0.0",
  "name": "My Store Content",
  "steps": [
    {
      "step": "setProductCategories",
      "categories": [
        { "name": "Clothing", "slug": "clothing" }
      ]
    },
    {
      "step": "setProducts",
      "products": [
        {
          "ref": "tshirt-01",
          "name": "Classic T-Shirt",
          "slug": "classic-tshirt",
          "type": "simple",
          "regular_price": "29.99",
          "category_slugs": ["clothing"]
        }
      ]
    }
  ]
}
```

== Installation ==

1. Upload the `plan-set` folder to `/wp-content/plugins/`
2. Activate through the Plugins menu
3. Navigate to **WooCommerce > Plan Set**

== Frequently Asked Questions ==

= Does this replace WooCommerce's built-in CSV import? =

Plan Set uses JSON instead of CSV and supports far more content types in a single file, including variations, cross-sells, reviews, and coupons. It's designed for complete store provisioning rather than simple product lists.

= How does Blueprint integration work? =

When WooCommerce 9.9+ Blueprint is active, Plan Set registers its step types with Blueprint. Plan Set steps appear alongside Blueprint's own steps in exports and imports.

= Can I generate Plan Set files with AI? =

Yes! The JSON format is designed to be AI-friendly. You can describe your product catalog in a conversation and have the AI generate a complete Plan Set file.

== Screenshots ==

1. Import tab with file upload and mode selector
2. Export tab with content type selection
3. Real-time import progress

== Changelog ==

= 1.0.0 =
* Initial release
* Full product import/export (simple, variable, grouped, external, downloadable)
* Taxonomy support (attributes, categories, tags, shipping classes)
* Reviews and coupons
* Three import modes (merge, replace, create only)
* WooCommerce Blueprint integration
* WP-CLI commands
* JSON schema validation
