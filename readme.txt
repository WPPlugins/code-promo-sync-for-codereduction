=== Code Promo Sync for Codereduction ===
Contributors: lespinsdessables
Tags: code promo, coupon, promo code, codes promo, affiliate
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the promo codes of codereduction.promo on your site: one page per brand, a brand search and categories, updated every day.

== Description ==

**Code Promo Sync for Codereduction** adds a promo code section to your WordPress site, fed by [codereduction.promo](https://www.codereduction.promo/), a French promo code site.

* One page per brand, at an address you choose (`/code-promo/brand-name/` by default). The template page is created for you when you connect the site, and you can redesign it like any WordPress page, with blocks or shortcodes.
* The current offers of each brand (title, value, end date), refreshed once a day.
* A brand search field, a grid of the brands with the most offers, and brand categories.
* The offers of a given brand anywhere on your site, for example inside a post about that brand.
* A display that follows your theme (font, colors, buttons), light or dark, or your own colors derived from a single main color.
* Titles, meta descriptions, addresses, layout (list or grid), corner radius and button text that you can change.
* Brand names, addresses and descriptions that you can edit: synchronization never overwrites your changes.

The offers are in French and are meant for French-speaking visitors. The plugin interface is available in French and English.

= How it works, in plain words =

* Your site shows the offers. The promo code itself is never on your site.
* The “See the code” button and the “See all offers” link open codereduction.promo in a new tab. The visitor reads the code there and goes to the merchant from that page. The links to merchants on codereduction.promo are affiliate links of codereduction.promo: the plugin does not pay any commission to the sites that use it.
* These links to codereduction.promo are ordinary links, which search engines follow. The plugin adds them only on the pages where you place its shortcodes, and only after you have agreed to this in the plugin settings.
* No account, no username, no password: you connect your site with one click.

= Blocks and shortcodes =

Every element exists both as a block of the WordPress editor (search for “promo code” in the block inserter) and as a shortcode, which works in any editor and in page builders such as Elementor, Divi or WPBakery through their “Shortcode” element.

* `[codes_promo]`: the offers of the brand, with the “See the code” button and the link to its other discounts. Options: `marque="nike"` to show a given brand anywhere on the site, `disposition="liste"` (list) or `"grille"` (grid).
* `[logo_marque]`: the logo of the brand. Options: `largeur="200"` (width in pixels), `marque="nike"`.
* `[categories_marque]`: the links to the categories of the brand.
* `[description_marque]`: your own description of the brand.
* `[search_marque]`: a brand search field with logos and offer counts. Change its prompt with `[search_marque placeholder="Your favorite brand..."]`.
* `[liste_marques]`: a grid of the brands with the most offers, with their logos. Options: `nombre="24"` (60 at most), `categorie="mode"` for the brands of one category.
* `[liste_categories_marque]`: the list of all categories, which unfolds on click.

In the title and the text of the template page, `{marque}` is replaced by the name of the brand and `{nb}` by the number of offers shown.

= Brands and logos =

The brands and logos displayed belong to their owners. Their presence implies no affiliation, authorization or official partnership with these brands. Offers are given for information only: the merchant's own terms prevail.

== External services ==

This plugin relies on the API of codereduction.promo, which provides the brands, categories and offers it displays. It cannot work without it. The service is provided by codereduction.promo: [terms of use](https://www.codereduction.promo/code-promo/cgu), [privacy policy](https://www.codereduction.promo/code-promo/cookies).

Nothing is sent before you tick the agreement box and click “Connect my site” in the plugin settings.

**When you connect the site** (once, or when you reconnect it): the plugin sends the address of your site, a random one-time verification value, the plugin version and the WordPress version. codereduction.promo then calls a public address of your site (`?rest_route=/cpsfc/v2/verification`) to check that the request really comes from it, and gives your site a key. The key is stored in your WordPress database.

**Once a day** (and when you click “Synchronize now”, a few times a day at most): the plugin asks for the list of brands and offers. It sends the key of your site, the plugin version and the WordPress version.

**In the visitor's browser**: logos are images hosted on codereduction.promo, so the visitor's browser loads them from there. When a visitor clicks “See the code”, “See all offers” or the “look for this brand on codereduction.promo” link, codereduction.promo opens in a new tab; the address of the “See the code” link contains a token that identifies the offer and your site, so that codereduction.promo knows which site the visitor comes from.

The plugin sends no personal data about your visitors and sets no cookie. The brand search runs on your own site.

== Installation ==

1. In the WordPress dashboard, go to **Plugins > Add New**, search for “Code Promo Sync for Codereduction”, install and activate it.
2. Open **Code Promo Sync > Settings**, tick the agreement box and click **Connect my site**. Your site must be online and served over https.
3. That is all: the template page of the brands is created for you, and every brand has its page. To customize it, click **Edit this page** in the settings.
4. Optional: add the brand search, the brand grid or the offers of a given brand anywhere on your site, with the plugin blocks or the shortcodes listed in **Code Promo Sync > Instructions**.

The first synchronization starts right after the connection; brands appear over the next few minutes.

== Frequently Asked Questions ==

= Do I need an account or API credentials? =
No. Since version 2.0, the site is connected with one click and no credentials are needed.

= Do I earn a commission? =
No. Visitors read the code on codereduction.promo, whose links to merchants are its own affiliate links. The plugin gives your site ready-made, always up-to-date promo code pages.

= Can I change the addresses of brand and category pages? =
Yes, in the settings. You can also change the address of a single brand in the brand list.

= Can I customize the display? =
Yes. By default the offers follow your theme: same font, same colors, same buttons, on light and dark themes alike. In the plugin settings you can choose your own colors instead (one main color is enough, each color can then be adjusted), pick a list or a grid, round the corners and change the button text, with a live preview. The brand page itself is an ordinary WordPress page that you can redesign.

= Does it work with my theme and my page builder? =
The display inherits the font and sizes of the place where it is inserted and adapts to the available width, from a full-width page to a narrow sidebar. It is tested with block themes and classic themes (Twenty Twenty-Five, Twenty Twenty-One, Astra, GeneratePress, Kadence). Blocks work in the block editor and the site editor; shortcodes work everywhere else, including page builders.

= What happens to my changes when the plugin synchronizes? =
The name, address, description and status of a brand that already exists on your site are never modified. Only its offers, logo and categories are updated.

= What happens when I deactivate or delete the plugin? =
Deactivating the plugin deletes nothing. Deleting it removes its brands, its offers, its categories and its settings.

= I am updating from version 1.x. What should I do? =
After the update, open the plugin settings and click “Connect my site”: the username and password of version 1 are no longer used and are deleted. Your brands keep their addresses. The promo codes stored by version 1 are deleted in the background, in small batches.

= In which language are the offers? =
In French only.

== Screenshots ==

1. A brand page: logo, categories, the current offers with the “See the code” button, and the link to the other discounts of the brand.
2. The brand search, with logos and offer counts.
3. One-click connection: no account and no password.
4. Appearance settings with a live preview: follow the theme or pick one main color, list or grid, rounded corners, button text.
5. Seven blocks for the WordPress editor; the matching shortcodes work everywhere else.
6. The offers of a brand inside a post and a grid of brands, both following the theme of the site.

== Changelog ==

= 2.0.0 =
* New connection: one click, no account, no username and no password. The credentials of version 1 are deleted.
* Much lighter: offers are stored in a dedicated table and read with a single query per page; the plugin no longer adds queries to the other pages of the site.
* One synchronization a day at a time specific to each site, in small batches, which downloads nothing when nothing has changed.
* “See the code” is now a plain link that opens the offer on codereduction.promo in a new tab; the promo code is no longer fetched by the visitor's browser from your site.
* Brand names, addresses, descriptions and statuses edited on your site are never overwritten.
* Brand pages are listed in the WordPress sitemap; the separate sitemap file of version 1 is removed.
* Deactivating the plugin no longer deletes anything; deleting it cleans everything up in small batches.
* The duplicate promo codes left by version 1 are deleted in the background.
* The template page of the brands is created automatically at connection.
* New display that follows the theme of the site (font, colors, buttons); own colors derived from one main color, list or grid layout, corner radius and button text, with a live preview.
* Seven blocks for the WordPress editor, next to the shortcodes.
* New: `[codes_promo marque="..."]` shows the offers of a given brand anywhere, and `[liste_marques]` shows a grid of brands.
* The list of all categories no longer needs any script.
* Titles agree with the number of offers (“1 code”, “5 codes”), and a brand without offers no longer shows “0 codes”.
* Requires WordPress 6.2 and PHP 7.4.

= 1.3 =
* Add a shortcode to display all brand categories in a select
* Fix sitemap generation

= 1.2 =
* Possibility to retrieve description from API (feature available on demand)

= 1.1 =
* Support for English and French
* Bug fixes

= 1.0 =
* First stable version.

== Upgrade Notice ==

= 2.0.0 =
Major update: after updating, open the plugin settings and click “Connect my site” (one click, no credentials) to display offers again.
