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

## Generating New AI Content

Use the plugin’s form to create new drafts or access generation tools directly inside the editor. See [Using the AI Content Generation Page](content-generation.md) for details on the form workflow, and [Inline AI Generation in Editors](inline-editor-buttons.md) to learn about the editor buttons and modal.

## Viewing and Managing AI-Generated Content

AI-generated drafts can be filtered and identified in the WordPress lists. See [Tracking AI Content](tracking-ai-content.md) for details on the filter options and indicators.

## Configuration and Settings

Refer to [Settings Reference](settings-reference.md) for an explanation of all available options and how to save your API credentials and model preferences.

## AI Production Queue

Content requests can be queued for background processing. See [Queue Management](queue-management.md) for how the queue works and available actions.

## Customizing AI Instructions

System instructions for each content type can be edited or reset from the Instructions page. See [instructions](instructions.md) for details on managing these prompts.

## Debugging and Logs

Debug mode records API activity and other events. Read [Debugging and Logs](debugging.md) for instructions on enabling this mode and viewing the log file.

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

