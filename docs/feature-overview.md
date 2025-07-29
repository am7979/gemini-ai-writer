# Gemini AI Writer – Feature Overview and Documentation

Gemini AI Writer is a WordPress plugin (code name **MohtavaKav**) that generates content drafts using Google's Gemini AI API. This document provides a comprehensive overview of all plugin features and guidance on what documentation to include for each aspect of the project. It is intended for developers and maintainers, and it should reside in the project’s GitHub docs folder for easy reference.

## Overview of Plugin Capabilities

* **AI Content Generation:** Generate draft posts, product descriptions, category descriptions, brand content, single paragraphs, and more via Google's Gemini API. The plugin securely communicates with the API using `wp_remote_post` and **encrypts API keys** in the database.
* **Multiple Content Types:** Supports various content types out-of-the-box, including:

  * **Blog Post** – Full-length article content.
  * **Blog Category** – Category description text.
  * **Product** – WooCommerce product description (with WooCommerce active, drafts are saved as products).
  * **Product Category** – Product category description.
  * **Brand Content** – Description for product brand taxonomies.
  * **Single Paragraph** – A standalone paragraph on any topic.
* **Dynamic Input Forms:** The content generation form is dynamic. It shows only the fields relevant to the chosen content type. For example, generating a product description will prompt for product name, brand, SKU, etc., whereas a blog post will prompt for keywords and an optional title.
* **Google Search Integration:** Optional integration with Google Search to fetch live results for more context in generated content. This can be enabled or disabled by the user in settings (default is enabled).
* **Markdown to HTML Conversion:** AI responses are returned in Markdown and automatically converted to HTML using the Parsedown library before saving to WordPress.
* **Localization and Translation:** The plugin’s interface is in Persian by default, but it is translation-ready with a provided `.pot` file. All user-facing strings (menus, prompts, messages) are written in Persian and can be translated to other languages.
* **Compatibility:** Works with both Classic Editor and Gutenberg Block Editor, and even adds integration for Elementor to trigger AI generation. This ensures the content generation features are accessible in various editing environments without issues.
* **Security & Cleanup:** Only authorized users (with specific roles/capabilities) can use the plugin features. API keys are stored encrypted. On uninstall, the plugin cleans up all its settings, queue items, and custom capabilities so no data is left behind.

**Documentation to include:** Provide an introduction to Gemini AI Writer, covering the above capabilities. Emphasize how it generates content and mention secure API usage and multiple content types. Highlight integration points (WooCommerce, Elementor, SEO plugins, etc.) and the general architecture (admin UI, background queue, etc.). This section can serve as a high-level README.

## Generating New AI Content

One of the core functionalities is generating new content with AI. There are two primary ways a user can initiate content generation:

1. **Via the Admin Menu (Dedicated Pages):**
   In the WordPress admin, under **Posts**, a submenu item **“محتوای جدید با AI”** (New Content with AI) is added. Clicking this opens the plugin’s main **Content Generation** page. This page is also accessible from the plugin’s top-level menu labeled **“محتواکاو”** (MohtavaKav). On this page, the user can select a content type and fill out a form with the details needed for that type. Key features of this interface:

   * **Content Type Selection:** A dropdown lets the user choose the type of content to generate (blog post, product, etc.). Only relevant types are shown depending on context (the Posts menu page limits to blog-related types, the Products menu page limits to product-related types).
   * **Dynamic Fields:** When a content type is selected, additional input fields appear for that type. For example:

     * *Blog Post:* prompts for a **main keyword** (with a tag input that allows multiple keywords) and an **optional suggested title**.
     * *Blog Category:* lets you choose to create a new category or update an existing one, and prompts for category name/slug or selection of an existing category.
     * *Product:* prompts for **Product Name**, **Brand Name**, and an **Identifier (ID or SKU)** if updating or linking to an existing product. It also allows entering product-specific keywords and uses the site name for context.
     * *Product Category:* similar to blog category, with new or existing category options for WooCommerce categories.
     * *Brand Content:* allows creating or updating a product brand taxonomy term, with fields for brand name (in English and local language), parent brand, etc..
     * *Single Paragraph:* typically only needs a topic or keywords.
   * **Form Submission – Queue vs. Immediate:** The form offers two submission buttons:

     * **“افزودن به صف تولید” (Add to Production Queue):** Adds the request to the background queue for processing later.
     * **“تولید و پیش‌نویس” (Generate and Draft):** Immediately sends the request to the AI API and, upon success, saves the content as a draft post (or other relevant object). This is done by setting a `process_immediately` flag internally before submission.
   * **Status Feedback:** While processing, the user sees status messages (e.g., *"در حال پردازش..."* meaning “Processing...”) and the form is disabled to prevent duplicate submissions. If generation is successful and a draft is created, the user is redirected to the edit screen of the new draft. If the user chose to queue the content instead, a success message is shown indicating the request was queued.
   * **Error Handling:** Any validation errors (missing API key, no content type selected, etc.) or API errors are reported back to the user as admin notices or alert messages. For example, if the AI provider is not configured or the API key is missing, the user will be prompted to fix that before proceeding.

   **Docs to create:** A guide for “**Using the Content Generator**” explaining how to access the generation page, select content types, fill in the form fields for each type, and choose between immediate generation vs. queuing. Include screenshots or code references for the form UI and field descriptions. Document the meaning of each field and option (especially for categories/products). Also describe what happens on success or error, so users know what to expect.

2. **Via the Post/Product Editor (Meta Box and Modal):**
   Gemini AI Writer integrates directly into the editing screens for posts, products, and taxonomy terms, providing a convenient way to generate or update content without leaving the editor:

   * **Post Editor Meta Box:** When editing or adding a WordPress post (or WooCommerce product), a meta box or button is available in the sidebar/publish area labeled **“تولید محتوا با AI”** (“Generate Content with AI”). In the Classic Editor, this appears as a button in the Publish meta box. In Gutenberg (Block Editor), it appears as a separate meta box in the sidebar. Clicking this button opens a modal window.
   * **Category/Tag/Brand Editor:** On category, tag, or product brand edit pages in WP Admin, a **“تولید محتوا با AI”** button is injected into the form as well. This allows generating text for category or tag descriptions using AI.
   * **The Action Selection Modal:** On clicking a generate button from an editor or list, the plugin first opens a small modal asking whether to **generate new content** or **rewrite existing content** (if applicable). This is particularly relevant for existing posts that already have content. The modal has two options (e.g., “Generate or Rewrite with AI”) and appears when you use the *“Generate/Rewrite”* row action on an existing post or term. If the content is empty (like a new post or category with no description), the plugin may skip this step and go straight to content input.
   * **The Content Input Modal:** If the user chooses to generate new content (or for new items), a full-screen modal form appears (very similar to the standalone generation page form) where they can input details (keywords, etc.) for that specific post/category. This form inside the modal includes the dynamic fields for the content type and an **“Additional Instructions”** textbox where the user can enter any extra prompt guidance. The user can then choose to add to queue or generate immediately from within the modal. Essentially, this is the same process as the main form, but accessible in-context.
   * **Rewrite Existing Content:** If the user chooses the rewrite option (for posts that already have content), the plugin will automatically send the existing post content to the AI for rewriting. This happens without further input – a loading overlay appears indicating the rewrite is in progress. Once done, the post content is replaced with the AI-rewritten content directly in the editor (and the post is marked as AI-generated). A success message (*“محتوا با موفقیت بازنویسی شد.”* meaning "Content was successfully rewritten") will be shown and the updated content saved. The post remains in draft (or its current status) so the user can review the changes.
   * **Row Actions in Lists:** In the Posts list and Products list, each item has a **“تولید یا بازنویسی با AI”** (“Generate or Rewrite with AI”) quick action added. Clicking this also triggers the modal workflow described above, targeting that specific item. For products, if a product has an associated brand or SKU, those are preloaded for context.
   * **Elementor Integration:** If a page or post is being edited in Elementor, the plugin inserts an “AI Generate Content” button into Elementor’s panel footer. Clicking it opens the same modal (defaulting to blog-post type). This ensures users designing in Elementor can still leverage AI content generation easily.

   **Docs to create:** A section on “**Inline AI Generation in Editors**” describing how to use the feature while editing content. This should explain the meta box/button in posts and products, the category editor integration, and how the modal works. Include steps for rewriting versus generating new content, with emphasis on how existing content can be replaced by AI suggestions. Mention the Elementor integration for completeness. This part of the documentation will help users understand they don’t always have to go to the main plugin page to use AI – they can do it contextually.

## Viewing and Managing AI-Generated Content

To help administrators manage AI-generated content, the plugin provides filtering and indicators in the post and product lists:

* **“All AI Productions” Filter:** In the Posts admin menu, a submenu **“همه تولیدات AI”** (“All AI Productions”) is added. This is essentially a shortcut to the Posts list filtered to show only AI-generated posts. Clicking it opens the Posts list with a filter query (posts where a special meta key `_generated_by_gemini` exists).
* **List Filters Dropdown:** On the All Posts screen and All Products screen, a dropdown filter appears to let the admin toggle between **All content**, **Only AI-generated**, or **Only non-AI (manual) content**. This filter (`gemini_generated_filter`) is added to the interface and when selected, it adjusts the list via meta query:

  * *“فقط تولید شده با AI”* – shows items with the `_generated_by_gemini` flag.
  * *“فقط نوشته‌های عادی”* – shows items without that flag.
  * Default (no filter) – by default, the plugin actually **hides AI-generated posts** from the main “All Posts” view to separate them from human-written content. This means unless the filter is used or the special menu link is clicked, AI drafts won’t clutter the regular post list. (Administrators can change this behavior if needed by removing that filter logic.)
* **AI Indicator Column:** The Posts and Products list tables have an extra column labeled “تولید شده با AI” (Generated by AI) with a lightbulb icon if the content was generated by Gemini. This provides a quick visual indicator of which items were AI-generated. (The icon is a dashicon: a lightbulb for generated content.)
* **Quick Actions:** As mentioned, each row has a “Generate/Rewrite with AI” action for convenience. For WooCommerce products, the action is labelled similarly and will allow updating the product description or other fields via AI.
* **Metadata Saved:** When AI generates a post or product, it saves a meta `_generated_by_gemini = true` on that post. It also records the content type (`_gemini_content_type`) and other details (like keywords used, brand name for products, etc.) as meta fields for reference. This metadata powers the filters and could be used in documentation to explain how the plugin distinguishes AI content.

**Docs to create:** A section on “**Tracking AI Content**” or “Managing AI Outputs” that explains how AI-generated posts are labeled and can be viewed. Document the use of the *All AI Productions* menu and the filter dropdown (with translations of what each option means). Explain the AI indicator column icon. This documentation will guide users in finding content the AI created, which is especially useful if many drafts are generated. Also, mention that AI drafts are saved as normal WordPress drafts (or products, or terms) which can then be reviewed, edited, and published like any other content.

## Configuration and Settings

The plugin provides a comprehensive **Settings** section where administrators can configure API credentials and generation parameters. This is found under **محتواکاو → تنظیمات** (Content Explorer → Settings) – which is the main page of the plugin:

* **AI Provider Selection:** A dropdown to choose the AI provider/backend. Currently, **Google** is the only option, and it is selected by default. (The UI hints that more models/providers may be added in the future, but other options are disabled for now.)
* **API Key Management:** An input field for the **Google Gemini API Key**. The first time, the admin should paste their key here and click **“ذخیره کلید API”** (Save API Key). The key is stored encrypted in the database for security. Once saved:

  * The field becomes read-only (masked) to avoid exposing the key in the browser.
  * A **“تغییر کلید”** (Change Key) button appears, allowing the admin to input a different key if needed.
  * A **“تست کلید API”** (Test API Key) button is available to verify that the provided key is valid and can connect to the Gemini API. On success or failure of the test, a status message is shown inline (e.g., “کلید معتبر است.” meaning "Key is valid", or an error message if not).
* **Model Selection:** A dropdown to select the specific Google Gemini model version to use. The options currently include:

  * Gemini 2.0 Flash Lite
  * Gemini 2.0 Flash
  * Gemini 2.5 Flash *(default)*
    The admin can choose a model; if an unsupported value is somehow set, the plugin will fall back to the default 2.5 Flash. This setting allows balancing between speed, cost, or output quality as different models may have different capabilities.
* **Internet Usage (Google Search):** A toggle (dropdown with Enabled/Disabled) for **“استفاده از اینترنت (Google Search)”**. If enabled, the Gemini API is allowed to perform web searches to gather real-time information when generating content. If disabled, the AI will rely only on its trained knowledge (which might be more suitable for creative writing or if you want to avoid extra API usage). This can be important for up-to-date factual content.
* **Generation Parameters (Model Settings):** These advanced settings fine-tune the AI's output:

  * **Temperature:** A numeric value (0 to 2) controlling the “creativity” or randomness of the AI’s output. The UI recommends a default of 0.7, where lower values yield more deterministic outputs and higher values yield more varied responses.
  * **Top-K:** An integer (1 to 64) limiting the sampling to the top K most likely tokens. Default is 40, meaning the model considers the 40 most likely next words. A value of 1 makes the output deterministic (always choosing the single most likely next token).
  * **Top-P:** A probability cutoff (0 to 1) for nucleus sampling. Default 0.95 means the model considers tokens until the cumulative probability reaches 95%. Lowering this can make output more focused.
  * **Max Output Tokens:** The maximum length of the AI response in tokens. Options range from 64 up to 65,535, plus a “dynamic” setting to allow the model’s maximum. The plugin sets 8192 as default, but recommends using 65,535 for the newest (Gemini 2.5) model which can produce very long outputs. The UI also has an option "حداکثر برای مدل فعلی" (“Maximum for current model”) which picks the optimal max for whichever model is selected.
* **Allowed User Roles:** A checklist of WordPress roles that are permitted to use Gemini AI Writer features. By default, only Administrators are checked. An admin can enable other roles (like Editors, Authors) to have access. Under the hood, the plugin manages a custom capability for AI generation and syncs it to the selected roles. This is important for multi-user sites where you may want content writers or shop managers to use AI tools.
* **Save Settings:** A **“ذخیره تنظیمات”** (Save Settings) button to persist all the above configurations. The settings are saved via AJAX for a smooth experience (a “Saved” confirmation will appear next to the button on success).
* **Settings Notices:** Any errors or important notices related to settings (for example, warnings if an unsupported model was selected or if certain libraries are missing) are shown as admin notices at the top of the page. For instance, if the Parsedown library were missing (for Markdown conversion), a notice would inform the admin, though the plugin includes this library by default.

**Docs to create:** A detailed “**Configuration**” or “**Settings Reference**” document. List each setting field with its label (both Persian and English translation) and explain its purpose. For example:

* *AI Provider:* (Currently only Google Gemini – explanation)
* *API Key:* how to obtain from Google AI Studio and input, mention encryption.
* *Model:* what each model means in terms of output or cost if known.
* *Use of Internet:* explain that enabling allows real-time search and when one might disable it.
* *Temperature, Top-K, Top-P:* explain in simple terms for non-ML experts.
* *Max Tokens:* how it limits output length (and that “dynamic” uses model’s max).
* *Allowed Roles:* how to use this to grant AI usage to other roles.
* *Saving & Testing:* describe the workflow to save the key and test it.
  Include any screenshots of the settings page if possible, and mention that all these settings are found on the plugin’s main page under the heading **“تنظیمات API Gemini”**.

## AI Production Queue

Gemini AI Writer features a background **Production Queue** system that can batch or delay content generation requests. This is useful for generating multiple pieces of content asynchronously or managing rate limits for the API. The **صف تولید** (Production Queue) page under the plugin menu provides a full interface for this queue.

**How the Queue Works:** Whenever a user submits a generation request via the form or modal, if they choose *“Add to Queue”* (and in some automated cases), the job is saved as a **Queue Item** instead of being processed immediately. The plugin registers a custom post type `gemini_queue_item` to represent each job in the queue. These queue items are not visible on the front-end or in normal post lists (they're marked `public => false` and used internally).

**Queue Processing:** A WP-Cron job (`gemini_ai_writer_process_queue_event`) is scheduled to run periodically to process the queue in the background. The plugin also allows manual control from the admin interface:

* If the site hits rate limits (by default, the plugin pauses processing after 10 requests per minute or 500 per day to avoid hitting API quotas), queued items remain pending until the limit window resets. The queue page will show the current daily usage and any limit reached status.
* Admins can manually trigger processing of individual or multiple items from the queue page (more on this below).

**Queue Page Interface:** On **محتواکاو → صف تولید** (Content Explorer → Production Queue), you will find:

* **Queue Stats:** At the top, a summary table shows:

  * Processed items count (how many items have completed).
  * Error count (how many items failed).
  * Pending count (how many are waiting or in progress).
  * Today’s API usage against the daily limit – displayed with a progress bar (e.g., “120 / 500”).

* **Filters (Views):** Just above the list of queue items are filter links for each content type and a trash view. These function like tabs:

  * *All* – all active items (default view).
  * *Blog Post, Product, etc.* – filter to items of that type.
  * *Trash* – items that were canceled/removed (the queue’s trash bin). The count of items in each category is shown next to the label.

* **Queue Table Columns:** The queue items are listed in a table with columns for:

  * **(Checkbox)** – to select items for bulk actions.
  * **جزئیات (Details):** A brief description of the request, typically either the title or the keywords involved. For example, if a blog post was to be generated, this might show the suggested title (if any) or the main keyword. Each item in details also has a **“جزئیات”** (Details) action link for more info.
  * **نوع محتوا (Content Type):** The type of content (blog post, product, etc.) for that item. It’s displayed in Persian (e.g., "مقاله بلاگ", "محصول").
  * **تاریخ (Date):** When the item was enqueued.
  * **وضعیت (Status):** The current status of the item shown as an icon:

    * Pending – clock icon.
    * Processing – a spinning update icon (indicates it’s currently being processed).
    * Complete – a checkmark (yes) icon.
    * Failed – an "X" (no-alt) icon.
      In the **Status** column, pending items also display quick action icons: a **Play button** to manually start processing immediately, and a **Cancel (×)** to move it to trash. Failed items show a Play button to retry them. These are implemented as links with nonce protection to trigger the respective actions.

* **Item Actions (Details column):** Each item’s **Details** cell contains additional actions:

  * **Details:** Clicking this will load a modal or inline detail view of the full parameters of that request (e.g., all meta fields, chosen settings). The plugin has an AJAX handler to fetch and display all stored parameters for the item, which the admin can see to understand what was requested.
  * **View Result:** If an item is completed successfully, a “View Result” link appears. For non-paragraph content, this link goes to the edit screen of the generated post/product (so the admin can review the draft content). For *single-paragraph* type, which doesn’t create a post, clicking “View Result” will open a modal showing the generated text in a read-only editor.
  * **Restore / Delete:** For items in the Trash, actions to **بازنشانی** (Restore) back to active queue or **حذف دائم** (Delete Permanently) are available. For failed items (active), a **لغو** (Cancel) link is provided, which moves them to trash (this is labeled as “لغو” meaning cancel, in the active queue context).

* **Bulk Actions:** At the top of the table, a bulk action dropdown lets the admin select multiple items and apply:

  * **“شروع صف” (Start Queue):** Immediately process all selected pending items one after another. The plugin will iterate through selected IDs, mark each as processing, generate content via the API, then mark as complete/failed accordingly. This essentially bypasses the cron schedule and does it on the spot (useful if you queued many items and want them done now).
  * **“لغو” (Cancel):** Moves all selected items to the trash (cancels them).

* **Automatic Processing:** If the cron is running, the queue will automatically process items over time. The interface updates (on page refresh) as items move from pending to processing to complete. The stats at the top help monitor progress and daily usage.

* **Usage Counters & Rate Limit:** The **مصرف API امروز (Today's API usage)** progress bar fills as requests are processed. When it hits 100% of the daily limit (default 500), new requests will not be processed until the next day unless manually overridden. Similarly, a transient tracks per-minute usage (10 per minute). If the limit is hit, the queue will pause (the status column might show items stuck as pending and the stats would indicate daily usage is maxed). In the log or debug, a message would note the rate limit exceeded. Admin documentation should mention these limits so the user isn’t surprised by the queue “stalling” after heavy use. (Advanced users can adjust `GEMINI_AI_WRITER_DAILY_LIMIT` and `MINUTE_LIMIT` via constants if needed.)

**Docs to create:** A section “**Using the Production Queue**” describing:

* What the queue is and when items go there (explain choosing “Add to Queue” vs immediate generation).
* The interface of the queue page: interpreting the stats, filtering items by type, understanding statuses.
* How to manually run a pending item or retry a failed item (single and bulk).
* How to cancel (and restore) queue items.
* Note the default rate limits and how the plugin prevents overuse (so users understand why some items remain pending).
* Possibly an example use-case: e.g., “If you want to generate 50 posts, you can add them all to the queue and let it run in the background, checking this page for progress.”
* Mention that removing the plugin will also remove all queue items (so the queue should be empty or not needed before uninstall, though the plugin does clear data on uninstall).

## Customizing AI Instructions (Prompt Templates)

Gemini AI Writer allows developers or power users to fine-tune the **system instructions (prompt templates)** that are sent to the AI for each content type. These instructions are the initial context given to the AI (in addition to the user inputs) and define how the content should be structured or written.

On the **دستورالعمل‌ها** (Instructions) page in the plugin menu, you can manage these prompt templates:

* **Content Type Tabs:** The page displays a tabbed interface for each content type (Blog Post, Blog Category, Product, Product Category, Brand Content, Single Paragraph). Clicking a tab (or using the hash in URL) switches the view to that content type’s instruction.
* **Viewing/Editing Instructions:** For each type, there is a large textarea containing the current **System Instruction** prompt text used by the AI. If you have never customized an instruction, the default text from the plugin’s `includes/system-instructions/<type>.txt` file is shown. You can modify this text as needed. For example, the blog post instruction might say (in Persian) to write in a certain tone, include headings, etc. – you can change these guidelines to alter the AI’s output.
* **Saving Changes:** Below each textarea is a **Save** button (**ذخیره**) specific to that content type. Hitting save will store your edited instruction in the WordPress database (an option named `gemini_ai_writer_instruction_<slug>`). A confirmation notice “دستور ذخیره شد.” (“Instruction saved.”) will appear upon success.
* **Reset to Default:** Next to save, a **“بازنشانی به پیش‌فرض”** (Reset to default) button is available. This will discard your custom changes for that content type and revert to the original default text from the plugin file. A notice “دستور به پیش‌فرض بازنشانی شد.” (“Instruction reset to default.”) confirms this action.
* **Prompt Writing Guide:** At the top of the Instructions page, there is a link to Google’s guide on prompt writing strategies (AI Google Gemini documentation) for reference. This is helpful for users to understand how to phrase instructions effectively.
* **Effect on Generation:** These system instructions are prepended to every AI request. They define the style/structure. For example, the default instructions might include placeholders like “{{TITLE}}” or guidelines such as “Write an engaging introduction” depending on content type. The plugin caches these instructions for efficiency – each edited instruction is cached for 12 hours (and the cache is cleared when you save or reset). Document that if a user changes instructions, the new instructions apply to subsequent generations (and cached older ones are invalidated).
* **Extensibility:** If developers add a new content type, they should also add a default instruction text file for it. This page automatically includes any new slug added via code (the tabs are generated from a function listing supported slugs). In the developer docs (AGENTS.md), steps are given on how to extend with new content types including adding instructions files. For now, the provided ones are those six types.

**Docs to create:** “**Custom Instructions**” documentation:

* Explain what system instructions are and how they influence AI output.
* Walk through the Instructions page UI: selecting a type tab, editing the text, saving, resetting.
* Possibly encourage the user (developer or advanced user) to only modify if they know what they are doing, since default prompts were tuned for good results.
* Mention caching: changes take effect immediately (the plugin clears the cached version on save/reset).
* If relevant, include an example snippet of an instruction prompt template so users recognize what they’re editing (if the files are not sensitive, maybe include a short example like how a blog post template might look).
* For developers: mention that new content types can be added by adding a new `.txt` in system-instructions and updating code, as per developer guide. But this might be beyond scope for user docs and more for internal dev docs.

## Debugging and Logs

For development and troubleshooting, Gemini AI Writer includes a **Debug mode** that logs detailed information about API calls and plugin operations. This is especially useful during development or if something isn’t working as expected.

* **Enabling Debug Mode:** To turn on verbose debugging, define the PHP constant `GEMINI_AI_WRITER_DEBUG` as `true` (for example, in `wp-config.php` or at the top of the plugin file). When this constant is true, the plugin:

  * Displays a **“Logs”** submenu under the plugin’s menu (محتواکاو → لاگ‌ها).
  * Outputs JavaScript console messages (prefixed with `[MohtavaKav]`) in the browser for client-side actions.
  * Writes detailed logs to a file `wp-content/gemini-ai-writer.log` for server-side events.
* **Logs Page (لاگ‌ها):** The Logs admin page shows the recent debug log entries:

  * If debug mode is off, this page will simply display “حالت دیباگ فعال نیست.” (“Debug mode is not active.”) and no logs.
  * If on, it reads the last 100 lines of the log file and displays them in a preformatted text area. This log includes timestamps and messages for actions like API requests, responses (or at least status), errors encountered, queue processing events, etc., generated by calls to `gemini_ai_writer_log_message()` in the code.
  * Actions on this page:

    * **Copy Log (کپی لاگ):** Copies the log text to clipboard (a button triggers a JS copy function).
    * **Download Log (ذخیره لاگ):** Provides a download of the entire log file. Clicking it triggers a file download of `mohtavakav_log_xxxx.txt`.
    * **Delete/Clear Log (حذف لاگ):** Clears the log file content. It immediately empties the file on disk to reset debugging (and adds a “log deleted” notice).
  * Only users with manage_options (admins) can view or manipulate logs; direct access is protected.
* **What is Logged:** When debug is enabled, the plugin logs key events. This includes:

  * API request payloads and responses (it may log response status or errors – full responses are logged if an error occurs with debug info).
  * Queue operations, e.g., adding an item (“Enqueued item 123”), processing start and end, and any errors during generation.
  * Warnings like missing libraries (Parsedown) or unsupported settings get logged or shown.
  * JavaScript actions, like when the admin script loads, or when certain UI elements are used, messages are printed to console for development.
* **SEO Keywords integration (Debug):** The plugin can fetch focus keywords from SEO plugins (Yoast SEO or RankMath) as part of its rewriting functionality. If debug is on and this fails or finds nothing, that could be logged. (While not directly a log feature, it’s a debug-related integration: the function `gemini_ai_writer_ajax_get_focus_keywords` tries to retrieve the SEO focus keyword for a post to possibly use it in prompts; success or failure would be silent unless debug.)
* **Usage:** For developers working on the plugin or trying to diagnose issues (like the AI not producing output, or queue items failing), enabling debug mode and checking this log is extremely helpful. It’s recommended to only enable it in a development environment or temporarily, as the log can contain sensitive info (like portions of content or API keys if errors print them, although the plugin tries not to log the raw API key).
* **Disabling Debug:** Simply set the constant back to false or remove it, and the log page will hide and logging will cease. (The log file will remain on disk until deleted; on uninstall the log file is not explicitly deleted, but since it’s in wp-content, it remains unless manually removed.)

**Docs to create:** A “**Debugging & Logs**” section:

* Explain how to enable debug mode (with code snippet).
* Describe what the Logs page shows and how to use Copy/Download/Clear.
* Emphasize this is for developers; regular users might not need it.
* Possibly reassure that if debug is off, the plugin runs quietly (so performance isn’t impacted).
* If needed, instruct to check browser console for `[MohtavaKav]` messages as well when debug is on.
* Mention the log file location (in case they want to view it via FTP or terminal).
* Encourage cleaning the log periodically (since it accumulates indefinitely until cleared or plugin removal triggers deletion of settings but not log file).

## Additional Features and Notes

Finally, here are additional features and integration points the documentation should cover to ensure completeness:

* **WooCommerce Integration:** The plugin detects WooCommerce and adapts accordingly:

  * A “New Content with AI” option is added under **Products** menu for convenience.
  * Generated product descriptions are saved as Draft WooCommerce products (complete with title, content, and even SKU if provided). If a product SKU or ID was given, it updates that product; otherwise, it creates a new product draft.
  * The plugin also supports product categories and product brands taxonomy as content types (as described above). If WooCommerce or a brands plugin is not active, those options either won’t appear or will show a notice (e.g., in the brand content form, if no brand taxonomy exists, it displays a message).
  * Document that the user must have WooCommerce active to generate product content; otherwise, product content generation will fall back to creating a regular post (the code notes if WooCommerce isn’t installed, a “product” generation will just produce a standard post draft). However, since the UI limits choices when WC is absent, this scenario is mostly avoided.

* **SEO Plugin Integration:** As touched on, if Yoast SEO or Rank Math is installed, the plugin tries to fetch the focus keyword of posts for use in prompts (particularly when rewriting). This is a behind-the-scenes feature – it means the AI might use the SEO focus keyword as a primary keyword if no other keyword is provided by user. It’s worth noting in the docs that the plugin is aware of SEO keywords, which could improve relevance of AI content to the site’s SEO targets.

* **Parsedown Library:** The plugin includes the [Parsedown](https://github.com/erusev/parsedown) library to convert Markdown to HTML. This is mostly transparent to the user – except that it ensures things like lists, headings, bold text from AI are properly formatted in the draft. In a developer context, you might mention this and that it’s under MIT License (the plugin provides the license file).

* **Roles and Capabilities:** Under the hood, the plugin defines a custom capability (e.g., `use_gemini_ai_writer`) and assigns it to chosen roles. Documentation for developers can mention the capability name in case custom role management is needed. Regular user docs can simply say “you can allow other user roles to use the plugin via the settings.” Also, the plugin syncs role capabilities on every `init` to ensure changes persist.

* **Performance Considerations:** Generating content can be a heavy operation (waiting on external API). By using AJAX and queue, the plugin avoids blocking the main UI. This can be documented as a feature: e.g., “Generation happens in the background. You can queue up content without locking your browser. Immediate mode uses AJAX, so the page doesn’t freeze – you’ll just be redirected when ready.” If the site has persistent object cache, mention that the queue uses WP Cron which requires visits or a cron service to trigger (common WP behavior).

* **Uninstall Clean-up:** When the plugin is uninstalled (via Plugins > Delete), it runs an uninstall routine that cleans up all its data:

  * Deletes the stored API key, model settings, generation parameters, role settings, custom instructions options, etc.
  * Deletes all queue items (the `gemini_queue_item` posts) and any meta associated.
  * Removes the custom capability from roles. This ensures no trace is left (for security and neatness).
    Document this so administrators know they won’t lose any normal posts, only the AI drafts (which are normal posts) would remain because those are actual content. The plugin does not delete content it created (so AI-generated posts will still be in your site after uninstall, but you’d lose the filter UI since the plugin is gone).

* **Future Extensibility:** If relevant, note that the code is structured to allow new providers or content types. For instance, mention that currently provider = Google is hardcoded, but the dropdown suggests more to come. Or that adding a new type requires adding a prompt file and adjusting the form (point to developer docs for that). This might not be needed in user docs, but is good in developer docs.

* **Translations:** The plugin UI is in Persian by default. If writing docs in English for developers, clarify any Persian terms (we have largely done that above). Possibly include a glossary of Persian UI terms to English, although we integrated translations inline.

* **Screenshots and Examples:** It’s helpful to include screenshots of each admin page (generation form, queue page, instructions page, etc.) in the docs if possible. Barring that, code references (like we have) can be used to illustrate.

In summary, Gemini AI Writer is a powerful tool that integrates AI into WordPress for content creation. Proper documentation should cover all the above features in detail so that both the plugin’s developer(s) and end-users (with technical inclination) can fully utilize and understand it. Each section of functionality – Content Generation, Content Management, Settings, Queue, Instructions, Debugging – should be documented with step-by-step usage, purpose, and any important notes or tips. This ensures the project has a complete guide to its capabilities and usage, living in the repository for easy access by the development team or open-source contributors.

