# Editing System Instructions

Gemini AI Writer lets administrators modify the prompt templates used for each
content type.
You can edit them under **محتواکاو → دستورالعمل‌ها** in the WordPress dashboard.

## Switching between content types

The page displays a row of tabs – one for each supported instruction.
Tabs are labelled like **Blog Post** or **Product**.
Click a tab (or use the `#slug` fragment in the URL)
to show that instruction’s panel.

## Editing text

Within each panel you will find a large textarea
containing the current instruction.
If you have never customized a type,
the text comes from `includes/system-instructions/<slug>.txt`.
Adjust the wording as desired.

## Saving and resetting

Click **ذخیره** under the textarea to store your changes.
The plugin saves the text in a WordPress option.
It clears any cached copy so new generations use the updated instruction.

If you wish to revert, press **بازنشانی به پیش‌فرض**. This deletes the option
and reloads the bundled file.
The cache is also cleared so defaults take effect immediately.

## Where templates live

Default instruction files reside in `includes/system-instructions/`.
When a request needs a template the plugin first checks for a saved option;
otherwise it loads the file.
It caches the result in a transient for twelve hours
under `gemini_instruction_<slug>`.
Developers can add new instruction files in this folder
and update the plugin code to register the slug.
Any new file will appear as its own tab
once the slug is returned by `gemini_ai_writer_instruction_slugs()`.
