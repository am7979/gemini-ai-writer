# Gemini AI Writer Settings Reference

This document describes all options found under **محتواکاو → تنظیمات**. The field names in brackets match the `name` attributes used in the settings form.

## AI Provider
* **Label:** "ارائه‌دهنده هوش مصنوعی"
* **Field name:** `gemini_ai_provider_setting`
* Stored option: `gemini_ai_writer_ai_provider`

Choose the backend used for generation. At the moment only **Google** is available.

## API Key
* **Label:** "کلید API Gemini"
* **Field name:** `gemini_api_key`
* Stored option: `gemini_ai_writer_api_key` (encrypted)

Enter your Gemini API key obtained from Google AI Studio. Once saved the field becomes read only and a **تغییر کلید** button lets you enter a new key.

### Testing the Key
Click the **تست کلید API** button (`gemini-test-api-key-btn`) to verify the key via AJAX. A green message confirms a valid key, otherwise a red error is shown.

### Saving the Key
Use **ذخیره کلید API** (`gemini-save-api-key-btn`) to store the key. The status appears next to the button.

## Google Model
* **Label:** "مدل گوگل"
* **Field name:** `gemini_google_model_setting`
* Stored option: `gemini_ai_writer_google_model`

Available options include `gemini-2.0-flash-lite`, `gemini-2.0-flash` and `gemini-2.5-flash`. See [`admin/settings-fields.php`](../admin/settings-fields.php) for the markup.

## Internet Usage
* **Label:** "استفاده از اینترنت (Google Search)"
* **Field name:** `gemini_internet_usage_setting`
* Stored option: `gemini_ai_writer_internet_usage`

Allow Gemini to perform Google searches when enabled.

## Temperature
* **Field name:** `gemini_temperature_setting`
* Stored option: `gemini_ai_writer_temperature`

Controls creativity (0–2). Default is `0.7`.

## Top‑K
* **Field name:** `gemini_top_k_setting`
* Stored option: `gemini_ai_writer_top_k`

Limits sampling to the most likely `K` tokens. Default `40`.

## Top‑P
* **Field name:** `gemini_top_p_setting`
* Stored option: `gemini_ai_writer_top_p`

Nucleus sampling probability cutoff. Default `0.95`.

## Max Tokens
* **Field name:** `gemini_max_tokens_setting`
* Stored option: `gemini_ai_writer_max_output_tokens`

Maximum length of the AI response. Values range from `64` up to `65535` with a special `dynamic` option for the selected model.

## Allowed Roles
* **Field name:** `gemini_roles_with_cap[]`
* Stored option: `gemini_ai_writer_roles_with_cap`

Check the WordPress roles that may use the plugin features.

## Saving Settings
After adjusting the above fields click **ذخیره تنظیمات** (`gemini-save-settings-btn`). The values are sent via AJAX and a confirmation message appears next to the button when successful.
