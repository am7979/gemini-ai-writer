# Using the AI Content Generation Page

To generate new drafts with Gemini AI Writer open the WordPress admin menu and navigate to **محتواکاو → محتوای جدید با AI**. The same page is accessible from the **Posts** and **Products** menus depending on context.

## Choosing a content type

At the top of the form you must select the desired content type. The dropdown and available options are defined in `admin/admin-page-content.php`:

```php
<select name="gemini_content_type" id="gemini_content_type" required>
    <option value=""><?php _e( 'انتخاب کنید...', 'gemini-ai-writer' ); ?></option>
    <option value="blog-post"><?php _e( 'مقاله وبلاگ', 'gemini-ai-writer' ); ?></option>
    <option value="blog-category"><?php _e( 'دسته بندی بلاگ', 'gemini-ai-writer' ); ?></option>
    <option value="product"><?php _e( 'محصول', 'gemini-ai-writer' ); ?></option>
    <option value="product-category"><?php _e( 'دسته بندی محصول', 'gemini-ai-writer' ); ?></option>
    <option value="brand-content"><?php _e( 'محتوای برند', 'gemini-ai-writer' ); ?></option>
    <option value="single-paragraph"><?php _e( 'تک پاراگراف', 'gemini-ai-writer' ); ?></option>
</select>
```

After a type is chosen, JavaScript displays the matching input fields for that type.

## Filling out dynamic fields

Each content type has its own group of inputs. For example the blog category fields begin with the following block:

```php
<div id="gemini-fields-blog-category-extra" class="gemini-content-fields" style="display:none;">
    <select name="blog_category_mode" id="blog_category_mode">
        <option value="new"><?php _e( 'ایجاد دسته جدید', 'gemini-ai-writer' ); ?></option>
        <option value="existing"><?php _e( 'افزودن به دسته‌های موجود', 'gemini-ai-writer' ); ?></option>
    </select>
    <input type="text" id="blog_category_name" name="blog_category_name" class="regular-text" />
    <!-- more fields omitted -->
</div>
```

Other groups include `product_category_*` fields for product categories, `product_name`, `brand_name` and `product_identifier` for products, brand fields such as `brand_content_name` and `brand_slug`, and paragraph fields like `paragraph_title` and `paragraph_type`.

A general textarea `prompt_instructions` lets you provide extra instructions for the AI.

## Queueing or generating immediately

Two buttons at the bottom control how your request is handled:

```php
<input type="hidden" name="process_immediately" id="process_immediately" value="0" />
<?php submit_button( __( 'افزودن به صف تولید', 'gemini-ai-writer' ), 'primary', 'generate_content_button', false ); ?>
<?php submit_button( __( 'تولید و پیش‌نویس', 'gemini-ai-writer' ), 'secondary', 'generate_and_draft_button', false ); ?>
```

Clicking **تولید و پیش‌نویس** sets `process_immediately` to `1` via JavaScript and submits the form so the plugin generates the content right away. You will be redirected to the edit screen of the new draft once the API call succeeds. **افزودن به صف تولید** leaves the field at `0` and merely enqueues the request for background processing.

## Status messages and errors

While the request is running a blue “در حال پردازش...” message appears in the `gemini-processing-feedback` area and the buttons become disabled. When successful the message turns green and either a textarea with the generated HTML or a redirect occurs. Validation or API failures display a red message instead and re‑enable the buttons.

Draft posts or products created immediately will open in the editor. Queued items simply show a confirmation that the request was added to the queue.

