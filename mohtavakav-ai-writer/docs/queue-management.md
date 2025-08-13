# Managing the Production Queue

The **صف تولید** page lets administrators monitor and control background generation requests. Items appear here whenever a user chooses **افزودن به صف تولید** instead of **تولید و پیش‌نویس**. Automated workflows can also enqueue items instead of processing them immediately.

## When a request goes to the queue

* Submitting the content form with **افزودن به صف تولید** saves the parameters as a queue item without calling the API.
* Clicking **تولید و پیش‌نویس** or triggering generation via inline buttons bypasses the queue and processes the request at once.
* Some bulk operations or automated tools may enqueue items directly. These queued items are processed later by a scheduled task or manually from the queue page.

Rate limits defined in [`includes/queue-handler.php`](../includes/queue-handler.php) pause processing after **`GEMINI_AI_WRITER_MINUTE_LIMIT`** requests per minute and **`GEMINI_AI_WRITER_DAILY_LIMIT`** per day. The defaults are 10/minute and 500/day:

````php
if ( ! defined( 'GEMINI_AI_WRITER_MINUTE_LIMIT' ) ) {
    define( 'GEMINI_AI_WRITER_MINUTE_LIMIT', 10 );
}
if ( ! defined( 'GEMINI_AI_WRITER_DAILY_LIMIT' ) ) {
    define( 'GEMINI_AI_WRITER_DAILY_LIMIT', 500 );
}
````

## Queue page overview

Opening **محتواکاو → صف تولید** shows statistics at the top:

* **تعداد آیتم‌های پردازش شده** – how many requests completed successfully.
* **تعداد خطاها** – number of failed items.
* **آیتم‌های در انتظار** – pending or currently processing items.
* **مصرف API امروز** – today’s usage versus the daily limit shown with a progress bar.

Filter links allow viewing all items, a specific content type, or the trash. Each entry lists **جزئیات**, **نوع محتوا**, **تاریخ**, and **وضعیت**.

### Item statuses and actions

The status column uses icons:

* **pending** – clock icon. Pending items show a **Play** icon to start immediately and an **X** icon to cancel.
* **processing** – spinning update icon.
* **complete** – checkmark icon with a link to view the result.
* **failed** – X icon. Failed items show a **Play** icon so you can retry and a **لغو** link in the actions.

Canceled items move to the trash where **بازنشانی** and **حذف دائم** links appear.

### Bulk actions

Above the table a dropdown provides two bulk actions:

* **شروع صف** – process all selected pending items right away. Items run sequentially until they finish or a rate limit is hit.
* **لغو** – move selected items to the trash.

The queue will also process items automatically via WP‑Cron. If rate limits stop processing, you can manually start the queue or individual items once limits reset.

## Manual start and cancel

Clicking the Play icon next to a pending item runs that single request immediately. The X icon cancels it by moving it to the trash. In the trash view you can restore an item or delete it permanently.

Using the **شروع صف** bulk action with no items selected will continue processing the queue from the next pending item onward. This is useful after hitting a rate limit or when you’ve added many items and want them generated instantly.
