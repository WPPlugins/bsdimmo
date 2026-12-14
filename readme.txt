=== BSDimmo ===
Contributors: ruebezahl
Tags: real estate, openimmo, property listings, immobilien, estate agent
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Imports OpenImmo real estate exports and shows them as a searchable property list with detail pages.

== Description ==

BSDimmo publishes the properties of an estate agent on their WordPress site. It reads exports in the OpenImmo XML format, the standard interface of German-speaking real estate software such as onOffice, FLOWFACT, Propstack, Empro or estateOffice.

* **Import** an OpenImmo ZIP under Properties > Import. New, changed and deleted properties are applied, a full export (VOLL) replaces the whole stock, images are added to the media library without duplicates.
* **Property list** at /immobilien/ with search (marketing type, property type, location, rooms, price, area) and sorting.
* **Detail page** with gallery, key facts, descriptions, features, energy certificate, price box and contact person.
* **Blocks** for the block editor: property list, property teaser and property search, plus the [bsdimmo_liste] shortcode.
* **Key facts box** to correct prices, areas, address and contact person in the editor.
* Works with block themes and classic themes. Colours and fonts follow CSS custom properties, all templates can be overridden in the theme.
* German translation included (formal and informal).

= BSDimmo Pro =

BSDimmo Pro is an optional add-on for agencies: it adds an enquiry form to the detail page (enquiries are emailed to the contact person and not stored) and an automatic import. The real estate software uploads the export via FTP and the site imports it every 15 minutes. It is available from [immo.bluestonedesign.de](https://immo.bluestonedesign.de/). BSDimmo works fully without it.

== Installation ==

1. Install and activate the plugin under Plugins > Add New.
2. Import your first OpenImmo ZIP under Properties > Import.
3. Link /immobilien/ in your menu, or place the "Property list" block on any page.

== Frequently Asked Questions ==

= Which software can export OpenImmo? =

Almost all German-speaking real estate software, for example onOffice, FLOWFACT, Propstack, Empro, estateOffice, Immowelt/ImmoScout tools and OIGEN. Ask your provider for an "OpenImmo export" to your own website.

= How do I change the look? =

Set CSS custom properties in your theme, e.g. `--bsdimmo-primary`, `--bsdimmo-accent` and `--bsdimmo-heading-font`. For bigger changes copy a file from the plugin's `templates/` folder to `yourtheme/bsdimmo/` and edit it there.

= The upload fails for large exports. =

The maximum upload size is set by your host and shown on the import page. Ask your host to raise `upload_max_filesize` and `post_max_size`, or use the FTP import of BSDimmo Pro.

= Is there an enquiry form? =

Not in this plugin. The detail page shows the contact person of the property. The optional BSDimmo Pro add-on adds an enquiry form to the detail page.

= Does the plugin connect to external services? =

No. Images are only downloaded from addresses that your own OpenImmo export contains.

== Changelog ==

= 0.3.0 =
* The enquiry form moved to the BSDimmo Pro add-on. The detail page keeps the contact person and offers the `bsdimmo_detail_after` action for add-ons.
* The Settings page appears only when an add-on adds settings (`bsdimmo_settings_fields`).

= 0.2.0 =
* English source texts with bundled German translation.
* Prefixed post type and taxonomies (bsdimmo_immobilie, bsdimmo_vermarktung, bsdimmo_objektart, bsdimmo_ort); URLs stay the same.
* Terms get fixed slugs from the OpenImmo values, names follow the site language.
* FTP import and update notice moved to the BSDimmo Pro add-on.

= 0.1.0 =
* First release: OpenImmo import, property list and search, detail page, enquiry form.

== Upgrade Notice ==

= 0.3.0 =
The enquiry form is no longer part of this plugin. Without the BSDimmo Pro add-on the detail page shows no form after the update. If your theme has its own bsdimmo/detail.php, redo it from the new templates/detail.php: an old copy causes a fatal error.

= 0.2.0 =
Renames the post type and taxonomies. Import your export again after the update.
