# AGENTS Instructions for Gemini AI Writer

These guidelines explain how the AI should interact with this repository.

## Checks before committing
- After modifying PHP files, run the following command to verify there are no syntax errors:
  ```bash
  find . -name '*.php' -print0 | xargs -0 -n1 php -l
  ```
- There are currently no automated tests.

## Repository structure
- `admin/` – code for the WordPress admin area plus related CSS/JS assets.
- `includes/` – helper functions and the Gemini API client. The `system-instructions/` subfolder stores text prompts for each content type.
- `public/` – front‑end assets.
- `languages/` – contains the translation template `.pot` file.

## Coding style
- Follow the WordPress coding standards.
- Comments may be written in Persian or English but should match the surrounding style.

## Pull Requests
- Provide a short English description of your changes.
- If you modify translatable strings, update the `.pot` file as well.
