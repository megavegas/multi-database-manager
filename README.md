# Multi Database Manager

موتور دیتابیس وردپرس برای جداسازی حرفه‌ای ووکامرس و تعویض موتور اصلی.

ریپو:

`https://github.com/megavegas/multi-database-manager`

نسخهٔ قبلی در `legacy/` مانده است. نسخهٔ ۲ مکانیسم جدید است.

## چه می‌کند

- قبل از `$wpdb` با `wp-content/db.php` بارگذاری می‌شود
- دیتابیس اصلی وردپرس را می‌توان به MySQL، PostgreSQL، SQLite، SQL Server یا MongoDB برد
- جدول‌های اختصاصی ووکامرس را به دامنهٔ جدا می‌فرستد
- پست، کاربر و ترم روی هسته می‌مانند تا JOIN فروشگاه نشکند

## نصب

1. پوشه را در `wp-content/plugins/multi-database-manager` بگذارید
2. افزونه را فعال کنید تا `db.php` نصب شود
3. از منوی **موتور دیتابیس** اتصال را تست و ذخیره کنید

تنظیمات در `wp-content/hamta-db-engine-config.php` است، نه در `wp_options`.

## جداسازی ووکامرس

جدول‌های `wc_*`، `woocommerce_*`، HPOS و Action Scheduler به دامنهٔ commerce می‌روند.

اگر هر دو طرف MySQL روی یک میزبان باشند، JOIN مخلوط با نام کامل دیتابیس اجرا می‌شود.

اگر موتور فروشگاه غیر MySQL باشد، گزینهٔ موتور متفاوت را روشن کنید و اول روی نسخهٔ آزمایشی امتحان کنید.

## هلپ

`docs/HELP-HAMTA-DB-ENGINE.md`
