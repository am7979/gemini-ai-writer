# Debugging and Logs

Gemini AI Writer includes an optional debug mode for troubleshooting.
When active the plugin logs detailed information about requests and
operations.

## Enabling debug mode

Define the constant `GEMINI_AI_WRITER_DEBUG` as `true` in `wp-config.php`
or before the plugin loads:

```php
define( 'GEMINI_AI_WRITER_DEBUG', true );
```

With debug enabled a log file `wp-content/gemini-ai-writer.log` collects
messages written by `gemini_ai_writer_log_message()`. You will also see a
new **لاگ‌ها** submenu under the plugin menu.

## Logs page features

Opening **محتواکاو → لاگ‌ها** shows the last 100 lines of the log. The
page provides three actions:

* **کپی لاگ** – copy the displayed log text to the clipboard.
* **ذخیره لاگ** – download the full log file.
* **حذف لاگ** – clear the log contents immediately.

These actions are available only when debug mode is active.

## Production usage

The log file grows continuously and may become large on busy sites. For
best performance enable debugging only while diagnosing issues and turn it
off again in production:

```php
define( 'GEMINI_AI_WRITER_DEBUG', false );
```

Disabling the constant hides the Logs page and stops writing to
`gemini-ai-writer.log`.
