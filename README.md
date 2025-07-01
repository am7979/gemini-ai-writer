# MohtavaKav

MohtavaKav is a WordPress plugin by [Sinsatech](https://sinsatech.com) that lets you generate draft content directly from your dashboard using Google's Gemini API. Generated text is stored as a standard draft post so you can review and edit it before publishing.

## Features

- Secure communication with Gemini API via `wp_remote_post`.
- API keys are encrypted before being saved in your database.
- Supports multiple content types including blog posts, product descriptions, brand text, single paragraphs, and more.
- Dynamic form fields show only the inputs required for the selected content type.
- Optional Google Search integration to provide the model with fresh results.
- AJAX based content generation with clear status messages.
- Generated Markdown content is automatically converted to HTML using Parsedown.
- Admin list filters and columns help you track AI‑generated posts.
- Ready for translation – a `.pot` file is provided in the `languages` folder.

## Installation

1. Download the plugin ZIP file.
2. In your WordPress dashboard go to **Plugins → Add New → Upload Plugin** and select the ZIP file.
3. Activate the plugin after installation.
4. Navigate to **Posts → محتوای جدید با AI** and save your Gemini API key.
5. Choose your desired content type, fill in the fields and generate content.

See `readme.txt` for more detailed Persian instructions.

## WooCommerce Product Support

If WooCommerce is active, any content generated for the **product** type will be
created as a draft WooCommerce product. This lets you use AI‑generated text
directly within your store catalog.

## Development

Source code is located in this repository. Text prompts for each content type live in `includes/system-instructions/`. JavaScript and CSS assets are under `admin/` and `public/`.

Pull requests are welcome. Please open an issue first to discuss major changes.

## Instruction Caching

System instructions loaded from the `includes/system-instructions` folder are cached in WordPress transients for twelve hours. Each entry is stored under `gemini_instruction_<slug>`. Saving or resetting an instruction clears the related transient so your changes take effect immediately.

## Debugging

Set the constant `GEMINI_AI_WRITER_DEBUG` to `true` to enable verbose logs. Administrators can set this constant in `wp-config.php` to enable verbose logging:

1. Edit `my-gemini-content-generator.php` or add the following to `wp-config.php` before the plugin loads:

```php
define( 'GEMINI_AI_WRITER_DEBUG', true );
```

2. Reload the admin page and open your browser's developer tools console. All debug messages are prefixed with `[MohtavaKav]` so you can easily tell them apart from logs created by other plugins.

## Custom DNS

If you encounter "userlocation" errors when contacting the Gemini API, open the plugin settings page and enable the **Custom DNS** option. Select one of the built‑in DNS pairs (Shecan, 403, Begzar, Electro) or enter your own primary and alternate values. Use the **Test DNS** button to ensure connectivity. Custom DNS requires the cURL extension so WordPress can set `CURLOPT_DNS_SERVERS`.

For advanced setups you may also define `GEMINI_AI_WRITER_DNS_SERVERS` in `wp-config.php`. This constant overrides the plugin setting and is applied via `CURLOPT_DNS_SERVERS` for all outgoing HTTP requests.

## Third-party libraries

This plugin bundles [Parsedown](https://github.com/erusev/parsedown) for converting Markdown output into HTML. Parsedown is released under the MIT License. A copy of the license is provided in `includes/lib/Parsedown-LICENSE.txt`.

## License

MohtavaKav is released under the [GPLv2 or later](LICENSE).
