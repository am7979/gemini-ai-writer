# AGENTS Instructions for Gemini AI Writer

These guidelines explain how the AI should interact with this repository.

## Checks before committing
- After modifying PHP files, run the following command to verify there are no syntax errors:
  ```bash
  find . -name '*.php' -print0 | xargs -0 -n1 php -l
  ```
- There are currently no automated tests.

Run the lint command from the repository root whenever a PHP file is edited. If
the command prints anything other than `No syntax errors detected` fix the
problem before committing.

## Repository structure
- `admin/` – code for the WordPress admin area plus related CSS/JS assets.
- `includes/` – helper functions and the Gemini API client. The `system-instructions/` subfolder stores text prompts for each content type.
- `public/` – front‑end assets.
- `languages/` – contains the translation template `.pot` file.

The main plugin bootstrap is `my-gemini-content-generator.php` which loads the
files under `admin/` and `includes/` depending on the current context.

`admin/` contains:
  * `admin-menu.php` – adds the plugin menu and sub‑menu items in WordPress
    admin.
  * `admin-page-content.php` – renders the settings page and content generation
    form.
  * `handle-form.php` – handles AJAX requests to generate content and save
    products or posts.
  * `css/` and `js/` – assets used in the admin interface.

`includes/` contains support code:
  * `gemini-api-handler.php` – wraps calls to the Google Gemini API.
  * `encryption.php` – encrypts and decrypts the stored API key.
  * `enqueue-scripts.php` – enqueues admin assets and passes localisation data to
    JavaScript.
  * `admin-filters.php` – adds list filters and columns in the admin screens.
  * `system-instructions/` – text files providing the default prompts for each
    supported content type.

`public/` currently only holds placeholder files in case front‑end functionality
is added later.

## Coding style
- Follow the WordPress coding standards.
- Comments may be written in Persian or English but should match the surrounding style.

## Pull Requests
- Provide a short English description of your changes.
- If you modify translatable strings, update the `.pot` file as well.

## Editor compatibility
All plugin features must work with both the Classic Editor and the Gutenberg block editor. Future updates should be tested in both editors and avoid relying on one editor being active.

## Elementor compatibility
Ensure the plugin works inside the Elementor editor as well. When updating the plugin verify that AI generation features and modals function correctly with Elementor active.

## Extending the plugin

To add a new content type or modify the prompts:

1. Create a new text file inside `includes/system-instructions/` with the slug of
   the content type. This file should contain the "system instruction" portion of
   the Gemini prompt.
2. Update the dropdown options and related fields in
   `admin/admin-page-content.php` and the validation logic in
   `admin/handle-form.php`.
3. When handling generation in `handle-form.php`, load the instruction with
   `gemini_ai_writer_get_system_instruction_from_file( 'your-slug' )` and build
   the user prompt accordingly.
4. If any new strings are displayed to the user run `xgettext` or your preferred
   tool to update `languages/gemini-ai-writer.pot`.

Translations live in the `languages/` directory. WordPress will automatically
load the appropriate `.mo` file when present.
-## Error messages
- All error messages should be displayed in Persian.
- All user-facing strings, such as menu items and page titles, must be written in Persian by default.
- When developing new features, ensure that debug mode (`GEMINI_AI_WRITER_DEBUG` set to true) produces informative console logs for administrators. PHP errors should be logged via `gemini_ai_writer_log_message()` and JavaScript should use `console.log` or `console.error` guarded by `geminiAiWriterAdmin.debug`.
