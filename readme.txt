=== Gradientthemes Front Page Elements ===
Contributors: gradientthemes
Tags: front page, woocommerce, demo import, wishlist, compare
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Front-page sections, wishlist, compare, product page options, social sharing and starter demo import for the Horizon Store theme.
 
== Description ==
 
Gradient Front Page Elements extends the Horizon Store theme with modular front-page sections and WooCommerce store tools in full compliance with WordPress.org guidelines:


* **Hero Slides & Promo Banners** – Customizer repeater controls for hero slides and promotional banner bands.
* **Services (Store Benefits)** – Icon picker (Dashicons, inline SVG, or uploaded image), 4 layouts, color & spacing controls.
* **Our Team** – Team member profiles with photos, roles, bios, email, and social links in grid, slider, or hover-overlay layouts.
* **Customer Testimonials** – Customer reviews with star ratings, verified buyer badges, optional Review JSON-LD schema, and 4 layouts.
* **Questions & Answers (FAQ)** – Accessible accordion in single-column, two-column, or side-image layout with FAQPage JSON-LD schema.
* **WooCommerce Product Page Options** – Gallery layouts, zoom/lightbox toggles, sticky add-to-cart bar, quantity stepper, direct Buy Now button, low-stock indicator, info modal, and recently viewed products slider.
* **Wishlist & Product Compare** – Lightweight vanilla JS Wishlist and side-by-side Compare table with `[horizon_store_wishlist]` and `[horizon_store_compare]` shortcodes.
* **Social Share & Contact Social Links** – Zero-script social share links on product pages and social profile buttons in the Contact section.
* **Starter Demo Importer & Exporter** – Import starter demos (with on-demand media download) or upload/export custom demo `.zip` packages.
* **Top Sales Banner & Newsletter Subscribers** – Announcement countdown bar and subscriber management tools.

== External Services ==

When you explicitly initiate a starter demo import from **Appearance > Demo Import**, this plugin downloads demo media files (product and section images) on demand from the official Gradient Themes demo server (`https://wordpress.gradientthemes.com/`). No user data or site information is sent to external servers; only standard HTTP GET requests for the demo's media assets are performed when you click **Start Import**.

* Service URL: https://gradientthemes.com/
* Privacy Policy: https://gradientthemes.com/privacy-policy/

== Installation ==

1. Upload the `gradientthemes-frontpage-elements` folder to `/wp-content/plugins/`, or install it through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Appearance > Customize > Home Sections** to configure front-page sections, or **Appearance > Demo Import** to import a starter demo.

== Changelog ==

= 1.0.3 =
* Added Hero Section with 3 layouts, text alignment, uppercase/italic toggles, image:content ratio, top/bottom image float, parallax background, overlay control, and Customizer partial edit buttons.
* Added Call-to-Action (CTA) section positioned before Our Team with 3 layouts, buttons:content ratio, background image/parallax, colors, and Customizer partial edit buttons.
* Read `GRADIENTTHEMES_FPE_VERSION` automatically from the plugin header via `get_file_data()`.
* Hidden placeholder labels outside Customizer preview and cleaned up Customizer descriptions.

= 1.0.2 =
* Initial release moving Services, Team, Testimonials, and FAQ sections from the Horizon Store theme into a companion plugin.


= 1.0.0 =
* Initial release moving Services, Team, Testimonials, and FAQ sections from the Horizon Store theme into a companion plugin.
