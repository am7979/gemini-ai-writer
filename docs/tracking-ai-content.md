# Tracking AI Generated Content

Gemini AI Writer labels drafts it creates so administrators can easily find them.
This document explains the menu link, list table filters and metadata used.

## “همه تولیدات AI” Submenu

A dedicated submenu appears under **Posts** labelled **"همه تولیدات AI"**.
The link points to the regular posts list with query parameters to only show
items that have the `_generated_by_gemini` flag. The menu is registered in
[`admin/admin-menu.php`](../admin/admin-menu.php):

```php
add_submenu_page(
    'edit.php',
    __( 'همه تولیدات Gemini', 'gemini-ai-writer' ),
    __( 'همه تولیدات AI', 'gemini-ai-writer' ),
    'manage_options',
    'edit.php?post_type=post&meta_key=_generated_by_gemini&meta_compare=EXISTS&gemini_generated_filter=generated'
);
```

Clicking this submenu opens the Posts list filtered to show only AI drafts.

## List Table Filters

On the **All Posts** and **All Products** screens a dropdown labelled
**"تولید شده با AI"** lets you filter the list:

* **نمایش همه** – show everything.
* **فقط تولید شده با AI** – posts/products with the `_generated_by_gemini` meta.
* **فقط نوشته‌های عادی** – items without that meta.

The dropdown is output by `gemini_ai_writer_add_generated_filter_dropdown()` in
[`includes/admin-filters.php`](../includes/admin-filters.php) and affects the
query in `gemini_ai_writer_filter_admin_posts_list()` and
`gemini_ai_writer_filter_admin_products_list()`.
By default AI drafts are hidden from the regular "All Posts" view unless this
filter is used or the submenu link is clicked.

## AI Indicator Column

Both posts and products have an extra column labelled **"تولید شده با AI"**. If a
row has the `_generated_by_gemini` flag a lightbulb dashicon is displayed.
The column is added by `gemini_ai_writer_add_generated_column()` and rendered via
`gemini_ai_writer_display_generated_column()`:

```php
$columns['generated_by_ai'] = __('تولید شده با AI', 'gemini-ai-writer');
// later
$is_generated = get_post_meta($post_id, '_generated_by_gemini', true);
```

This provides a quick visual cue of which items came from Gemini.

## Metadata Saved on AI Drafts

Whenever content is generated the plugin stores two key meta fields on the post
or product:

* `_generated_by_gemini` set to `true` – marks the item as AI generated.
* `_gemini_content_type` – records the type used (e.g. `blog-post`, `product`).

The metadata is written in several places, for example during immediate
generation in [`admin/handle-form.php`](../admin/handle-form.php):

```php
update_post_meta( $post_id, '_generated_by_gemini', true );
update_post_meta( $post_id, '_gemini_content_type', 'blog-post' );
```

Queue processing uses the same keys
(see [`includes/queue-handler.php`](../includes/queue-handler.php)).

## Editing AI Drafts

AI drafts are saved as normal WordPress posts or WooCommerce products. You can
open them in the editor, make any changes and publish just like manually written
content.
