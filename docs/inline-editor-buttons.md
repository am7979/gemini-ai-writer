# Inline AI Generation in Editors

Gemini AI Writer embeds "Generate Content with AI" buttons across several editing screens so you can request AI assistance without leaving the page.

## Post and Product Editors

When editing a blog post or WooCommerce product you will see a **"تولید محتوا با AI"** button. In the Classic Editor this button appears in the Publish meta box; in Gutenberg it shows as its own sidebar meta box.

The button is added by `gemini_ai_writer_register_button_metabox()` in [`admin/meta-boxes.php`](../admin/meta-boxes.php) which hooks into `add_meta_boxes`. Classic editor support uses `gemini_ai_writer_submitbox_button()` to place the button inside the existing submit box:

```php
add_action( 'add_meta_boxes', 'gemini_ai_writer_register_button_metabox', 10, 2 );
// Classic editor placement
add_action( 'post_submitbox_misc_actions', 'gemini_ai_writer_submitbox_button' );
```

Clicking the button triggers a modal workflow handled by `admin/js/admin-script.js`. The first modal asks whether you want to **generate new** content or **rewrite existing** content. Choosing **rewrite** sends the current post content to the server via AJAX. When the response returns, the editor text is replaced with the AI result and a success notice appears.

## Taxonomy Forms

Edit screens for categories, product categories and brands also gain a "Generate Content with AI" button. This is injected by `gemini_ai_writer_term_edit_button()` (see [`admin/meta-boxes.php`](../admin/meta-boxes.php)) and works the same way as in posts—first showing the action-selection modal and then opening the full form if generating new text.

## Elementor

If a post is edited with Elementor, `admin/js/elementor-integration.js` inserts an AI button into the panel footer. It opens the same modal interface (defaulting to blog-post type) so Elementor users can quickly generate or rewrite content.

## Action-Selection Modal

The modal template [`admin/templates/action-selection-modal.php`](../admin/templates/action-selection-modal.php) displays two options:

* **تولید محتوای جدید** – open the content input form to create fresh text.
* **بازنویسی محتوای فعلی** – immediately rewrite the existing content.

After choosing **generate**, another modal shows the dynamic input fields where you can provide keywords and additional instructions. Submitting can add the request to the queue or generate immediately.

Selecting **rewrite** shows a short loading overlay while the plugin sends the current content to Gemini. Once the API responds, the text in the editor is replaced automatically so you can review the new version before saving.

