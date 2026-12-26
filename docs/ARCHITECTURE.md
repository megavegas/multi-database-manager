# معماری — Multi Database Manager

## مسیر بارگذاری

`wp-config.php` → `wp-settings.php` → `require_wp_db()` → `wp-content/db.php` → `WpdbBridge`

تنظیمات از فایل خوانده می‌شود چون `wp_options` خودش داخل دیتابیس است.

## دامنه‌ها

- `core`: جدول‌های وردپرس
- `commerce`: جدول‌های ووکامرس

اگر یک کوئری فقط یک دامنه را لمس کند، همان اتصال اجرا می‌شود.

اگر هر دو دامنه MySQL هم‌میزبان باشند، نام جدول با نام دیتابیس qualify می‌شود.

## درایورها

`DriverInterface` برای اتصال، کوئری، escape و فهرست جدول.

مای‌اس‌کیوال با mysqli.

بقیهٔ SQL با PDO.

مونگو با `mongodb` extension و مترجم SQL محدود.
