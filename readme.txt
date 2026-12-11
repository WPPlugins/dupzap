=== DupZap ===
Contributors: grooveline
Tags: duplicate, clone, copy, posts, pages
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Clone posts, pages, and custom post types with one click. Lightweight and intuitive!

== Description ==
**DupZap** makes duplicating content in WordPress simple and efficient. Whether you're a blogger, designer, or developer, this plugin helps you quickly duplicate posts, pages, or custom post types with just one click.

Lightweight and fully compatible with the WordPress admin UI, DupZap adds a "Clone" link to each post/page list for instant duplication.

== Features ==
* Duplicate any post, page, or custom post type
* Copies title, content, excerpt, taxonomies, featured image, and meta fields
* Respects user permissions: only items the current user can edit can be cloned
* Fast and intuitive integration into WordPress admin interface
* No settings required — just activate and go

== Installation ==
1. Upload the `dupzap` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to the posts or pages list and click the **"Clone"** link under the item you want to duplicate.

== Frequently Asked Questions ==

= Does DupZap support custom post types? =
Yes. Any public post type will include a "Clone" link automatically.

= What data is copied when duplicating? =
The plugin copies the post title, content, excerpt, author, featured image, taxonomies (categories/tags), and all custom fields.

= Who can clone an item? =
A user can clone an item only if they are allowed to edit that item and to create items of the same type. For example, a Contributor can clone their own posts but not other users' posts.

= Can I change which custom fields are copied? =
Yes. Use the `dupzap_excluded_meta_keys` filter to add or remove meta keys that should not be copied. Internal WordPress keys such as `_edit_lock` are excluded by default.

= Is there a settings page? =
No settings required. DupZap works out of the box.

== Screenshots ==
1. "Clone" link on post/page list
2. Duplicated post appears as a draft

== Changelog ==

= 1.0.2 - 2026.12.11 =
* Security: Cloning now requires permission to edit the source item. Previously, any user who could edit posts (including Contributors) could clone private or password-protected posts written by others and read their content.
* Fix: Backslashes in content and custom fields (for example, escaped characters in block attributes) are no longer lost when cloning.
* Fix: Internal meta keys (such as `_edit_lock` and `_wp_old_slug`) are no longer copied, and the featured image is no longer stored twice.
* Fix: The "Post cloned successfully!" notice is now displayed.
* Improvement: The post password, parent, menu order, and comment settings are now copied.
* Improvement: Bundled translations are now loaded.
* Added filters `dupzap_supported_post_types` and `dupzap_excluded_meta_keys`, and action `dupzap_post_cloned`.
* Confirmed compatibility with WordPress 7.2.

= 1.0.1 - 2026.08.20 =
* Confirmed compatibility with WordPress 7.1.

= 1.0.0 =
* Initial release with post, page, and CPT cloning support.

== Upgrade Notice ==
= 1.0.2 =
Security fix: users can no longer clone posts they are not allowed to edit. Also fixes lost backslashes in cloned content. Update recommended.

= 1.0.0 =
First release of DupZap. Enjoy fast and easy content duplication!
