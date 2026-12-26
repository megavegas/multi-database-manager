# Multi Database Manager

راهنمای کار با پنل، به سه زبان. اول زبان را انتخاب کنید.

Help for using the panel, in three languages. Choose a language first.

دليل استخدام اللوحة بثلاث لغات. اختر اللغة أولاً.

- [فارسی](docs/help/fa.md)
- [English](docs/help/en.md)
- [العربية](docs/help/ar.md)

صفحهٔ اول همین مخزن خود راهنماست. متن کامل هر زبان پایین آمده است.

## فارسی

این راهنما برای مدیر سایت است. هر بخش همان دکمه‌هایی را می‌گوید که روی صفحه می‌بینید.

لازم نیست برنامه‌نویس باشید. کار را مرحله‌به‌مرحله انجام دهید. در پایان بررسی سلامت را بزنید. سبز یعنی سایت کار می‌کند. قرمز یعنی برگشت به حالت قبل.

## این پنل چه فایده‌ای دارد؟

این پنل دو کار عملی انجام می‌دهد: فروشگاه ووکامرس را از دیتابیس وردپرس جدا می‌کند، یا کل سایت را به دیتابیس دیگری می‌برد.

فایده جداسازی این است که سفارش، سبد و صف کارهای فروشگاه روی دیتابیس جدا می‌مانند و هستهٔ وردپرس سبک‌تر می‌ماند.

فایده تعویض دیتابیس این است که می‌توانید سایت را به MySQL دیگر، یا در صورت نیاز به PostgreSQL، SQLite، SQL Server یا MongoDB ببرید.

نتیجهٔ درست برای شما این است: سایت باز شود، ورود کار کند، پیشخوان باز شود، و اگر فروشگاه دارید محصول و سفارش خوانده شوند.

## قبل از هر تغییر

اول از کل سایت و دیتابیس پشتیبان بگیرید.

اگر می‌توانید، اول روی یک نسخهٔ آزمایشی امتحان کنید؛ نه روی سایت زنده.

یک نفر با دسترسی مدیر وردپرس و دسترسی ساخت دیتابیس باید این کار را انجام دهد.

تا وقتی بررسی سلامت سبز نشده، هیچ دیتابیس یا جدول قبلی را پاک نکنید.

## نقشه همین صفحه

بررسی سلامت: می‌گوید سایت بعد از کار درست است یا نه.

جداسازی فروشگاه: مشخصات دیتابیس فروشگاه و روشن کردن جداسازی.

تعویض دیتابیس: مشخصات دیتابیس اصلی جدید.

کپی داده‌ها: اول آزمایش، بعد کپی واقعی. آزمایش چیزی را عوض نمی‌کند.

راهنما: همین متن. زبان پنل را از بالای صفحه عوض کنید.

## معنی خانه‌های اتصال

موتور: نوع دیتابیس. برای سایت واقعی معمولاً MySQL / MariaDB را انتخاب کنید.

میزبان: نشانی سرور دیتابیس. اغلب localhost است.

پورت: شماره درگاه. با عوض کردن موتور، عدد پیشنهادی خودش پر می‌شود.

نام دیتابیس: اسم دیتابیس جدید. برای SQLite باید مسیر فایل را بنویسید.

نام کاربری و رمز: همان کاربری که به آن دیتابیس دسترسی دارد. اگر رمز را خالی بگذارید، رمز قبلی عوض نمی‌شود.

تست اتصال فقط وصل شدن را چک می‌کند. هنوز داده جابه‌جا نمی‌شود.

## جداسازی فروشگاه؛ قدم‌به‌قدم

این کار جدول‌های اختصاصی فروشگاه را به دیتابیس جدا می‌برد. محصول، نوشته، کاربر و تنظیمات روی دیتابیس وردپرس می‌مانند تا فروشگاه نشکند.

1. از میزبان بخواهید یک دیتابیس خالی برای فروشگاه بسازد و نام، کاربر و رمز را به شما بدهد.
2. زبانه جداسازی فروشگاه را باز کنید. مشخصات را بنویسید. تست اتصال را بزنید. اگر پیام موفقیت آمد، ذخیره کنید. هنوز تیک جداسازی را نزنید.
3. زبانه کپی داده‌ها را باز کنید. آزمایش جداسازی فروشگاه را بزنید. باید تعداد جدول و ردیف را ببینید و خطایی نباشد.
4. اگر آزمایش خوب بود، کپی جدول‌های فروشگاه را بزنید و صبر کنید تا تمام شود.
5. برگردید به جداسازی فروشگاه. تیک جداسازی فروشگاه روشن باشد را بزنید. تیک جدول‌های قبلی را روشن نگه دارید. ذخیره کنید.
6. خودتان یک محصول، سبد خرید و صفحه اصلی را باز کنید. بعد بررسی سلامت را بزنید.

## تعویض دیتابیس اصلی؛ قدم‌به‌قدم

این کار همه داده‌های سایت را به دیتابیس جدید کپی می‌کند. تا وقتی موتور جدید روشن نشده، سایت هنوز از دیتابیس قبلی می‌خواند.

1. دیتابیس خالی مقصد را بسازید. از سایت و دیتابیس فعلی پشتیبان بگیرید.
2. زبانه تعویض دیتابیس را باز کنید. موتور و مشخصات مقصد را بنویسید. تست اتصال را بزنید و ذخیره کنید. هنوز موتور جدید را روشن نکنید.
3. در کپی داده‌ها اول آزمایش تعویض دیتابیس اصلی را بزنید. اگر خطا نبود، کپی همه داده‌ها به دیتابیس جدید را بزنید.
4. برگردید، تیک موتور جدید روشن باشد را بزنید و ذخیره کنید.
5. از پیشخوان خارج شوید و دوباره وارد شوید. صفحه اصلی را باز کنید. بعد بررسی سلامت را بزنید.

## چطور بفهمیم کار درست انجام شده؟

سبز یعنی کارهای اصلی انجام شده است. زرد یعنی سرور نتوانست صفحه را از داخل خودش باز کند؛ خودتان صفحه اصلی، ورود و پیشخوان را در مرورگر باز کنید.

قرمز یعنی بعضی کارها انجام نشده. دکمه برگشت به حالت قبل را بزنید. این دکمه موتور و جداسازی را خاموش می‌کند و داده‌های کپی‌شده را پاک نمی‌کند.

بعد از برگشت، دوباره بررسی را بزنید تا سبز شود. بعد علت را پیدا کنید؛ معمولاً مشخصات اتصال یا کپی ناقص است.

اگر پیشخوان اصلاً باز نشد، از میزبان بخواهید فایل wp-content/db.php را موقتاً تغییر نام دهد تا وردپرس به دیتابیس همیشگی برگردد.

## کدام موتور را انتخاب کنیم؟

برای سایت واقعی، MySQL / MariaDB امن‌ترین انتخاب است؛ مخصوصاً اگر فروشگاه هم جدا می‌شود و هر دو روی یک سرور MySQL هستند.

PostgreSQL، SQLite و SQL Server به افزونه PHP همان موتور نیاز دارند. اگر تست اتصال شکست خورد، اول از میزبان بپرسید آن افزونه نصب است یا نه.

برای SQLite، نام دیتابیس مسیر فایل است. مثال: wp-content/hamta-wp.sqlite داخل پوشه سایت.

MongoDB فقط بخش محدودی از دستورهای وردپرس را اجرا می‌کند. برای فروشگاه زنده پیشنهاد نمی‌شود.

اگر موتور فروشگاه با موتور وردپرس فرق دارد، تیک موتور متفاوت را روشن کنید و اول روی نسخه آزمایشی امتحان کنید.

## کارهایی که نباید کرد

قبل از سبز شدن بررسی، دیتابیس یا جدول قبلی را پاک نکنید.

موتور را قبل از کپی واقعی روشن نکنید؛ سایت به دیتابیس خالی وصل می‌شود.

رمز دیتابیس را در ایمیل عمومی یا گیت نگذارید.

اگر فایل db.php از افزونه دیگری از قبل باشد، آن را دستی پاک نکنید؛ اول پشتیبان بگیرید.

جداسازی را روی سایت زنده، بدون نسخه آزمایشی و بدون پشتیبان شروع نکنید.

## English

This guide is for the site manager. Each section names the same buttons you see on the screen.

You do not need to be a programmer. Follow the steps. At the end run the health check. Green means the site works. Red means go back to the previous state.

## What is this panel for?

This panel does two practical jobs: it splits the WooCommerce store from the WordPress database, or it moves the whole site to another database.

The benefit of a split is that orders, cart sessions, and store job queues live on a separate database, so the WordPress core stays lighter.

The benefit of changing the database is that you can move the site to another MySQL server, or if needed to PostgreSQL, SQLite, SQL Server, or MongoDB.

A correct result for you is: the site opens, login works, the dashboard opens, and if you have a store, products and orders can be read.

## Before any change

First back up the whole site and the database.

If you can, try this on a staging copy first, not on the live site.

Someone with WordPress admin access and permission to create a database should do this work.

Do not delete any old database or table until the health check is green.

## Map of this screen

Health check: tells you whether the site is healthy after the work.

Split store: store database details and turning the split on.

Change database: details of the new main database.

Copy data: dry test first, then the real copy. The dry test changes nothing.

Help: this text. Change the panel language at the top of the page.

## What the connection fields mean

Engine: the database type. For a live site, usually choose MySQL / MariaDB.

Host: the database server address. Often localhost.

Port: the port number. Changing the engine fills the usual port.

Database name: the new database name. For SQLite, write the file path.

Username and password: the account that can open that database. If you leave the password empty, the old password stays.

Test connection only checks that a connection works. It does not move data yet.

## Split the store, step by step

This job moves store-owned tables to a separate database. Products, posts, users, and settings stay on the WordPress database so the store does not break.

1. Ask the host to create an empty store database and give you the name, user, and password.
2. Open Split store. Enter the details. Press Test connection. If it succeeds, save. Do not tick store split yet.
3. Open Copy data. Press Dry-test store split. You should see table and row counts, with no errors.
4. If the test is good, press Copy store tables and wait until it finishes.
5. Go back to Split store. Tick Turn store split on. Leave the old-tables box ticked. Save.
6. Open one product, the cart, and the homepage yourself. Then run the health check.

## Change the main database, step by step

This job copies all site data to the new database. Until the new engine is turned on, the site still reads the old database.

1. Create the empty destination database. Back up the current site and database.
2. Open Change database. Enter the destination engine and details. Test the connection and save. Do not turn the new engine on yet.
3. On Copy data, first press Dry-test main database change. If there is no error, press Copy all data to the new database.
4. Come back, tick Turn the new engine on, and save.
5. Log out of the dashboard and log in again. Open the homepage. Then run the health check.

## How do you know the work succeeded?

Green means the main jobs worked. Yellow means the server could not open a page from inside itself; open the homepage, login, and dashboard in your browser.

Red means some jobs failed. Press Go back to the previous state. That button turns the engine and split off and does not delete copied data.

After going back, run the check again until it is green. Then find the cause; usually wrong connection details or an incomplete copy.

If the dashboard will not open at all, ask the host to rename wp-content/db.php for a while so WordPress returns to the usual database.

## Which engine should you choose?

For a live site, MySQL / MariaDB is the safest choice, especially if the store is also split and both sides are MySQL on the same server.

PostgreSQL, SQLite, and SQL Server need the matching PHP extension. If Test connection fails, first ask the host whether that extension is installed.

For SQLite, the database name is a file path. Example: wp-content/hamta-wp.sqlite inside the site folder.

MongoDB runs only a limited set of WordPress commands. It is not recommended for a live store.

If the store engine is different from WordPress, tick the different-engine box and try a staging copy first.

## What not to do

Do not delete the old database or tables before the check is green.

Do not turn the engine on before the real copy; the site would connect to an empty database.

Do not put the database password in public email or git.

If another plugin already owns db.php, do not delete it by hand; take a backup first.

Do not start a split on the live site without a staging copy and a backup.

## العربية

هذا الدليل لمدير الموقع. كل قسم يذكر نفس الأزرار التي تراها على الشاشة.

لست بحاجة لأن تكون مبرمجاً. نفّذ العمل خطوة بخطوة. في النهاية شغّل فحص السلامة. الأخضر يعني أن الموقع يعمل. الأحمر يعني الرجوع إلى الحالة السابقة.

## ما فائدة هذه اللوحة؟

هذه اللوحة تؤدي عملين عمليين: تفصل متجر وكومرس عن قاعدة بيانات ووردبريس، أو تنقل الموقع كله إلى قاعدة بيانات أخرى.

فائدة الفصل أن الطلبات وجلسات السلة وطابور أعمال المتجر تبقى على قاعدة منفصلة، فيصبح قلب ووردبريس أخف.

فائدة تغيير قاعدة البيانات أنك تستطيع نقل الموقع إلى خادم MySQL آخر، أو عند الحاجة إلى PostgreSQL أو SQLite أو SQL Server أو MongoDB.

النتيجة الصحيحة لك هي: يفتح الموقع، ويعمل تسجيل الدخول، وتفتح لوحة التحكم، وإذا كان لديك متجر تُقرأ المنتجات والطلبات.

## قبل أي تغيير

خذ أولاً نسخة احتياطية من الموقع كله ومن قاعدة البيانات.

إن استطعت، جرّب أولاً على نسخة تجريبية وليس على الموقع الحي.

يجب أن ينفذ هذا العمل شخص لديه صلاحية مدير ووردبريس وصلاحية إنشاء قاعدة بيانات.

لا تحذف أي قاعدة بيانات أو جدول سابق قبل أن يصبح فحص السلامة أخضر.

## خريطة هذه الصفحة

فحص السلامة: يخبرك إن كان الموقع سليماً بعد العمل.

فصل المتجر: بيانات قاعدة بيانات المتجر وتشغيل الفصل.

تغيير قاعدة البيانات: بيانات قاعدة البيانات الرئيسية الجديدة.

نسخ البيانات: التجربة أولاً ثم النسخ الحقيقي. التجربة لا تغيّر شيئاً.

الدليل: هذا النص. غيّر لغة اللوحة من أعلى الصفحة.

## معنى حقول الاتصال

المحرك: نوع قاعدة البيانات. للموقع الحي اختر عادة MySQL / MariaDB.

المضيف: عنوان خادم قاعدة البيانات. غالباً localhost.

المنفذ: رقم المنفذ. عند تغيير المحرك يُملأ الرقم المعتاد تلقائياً.

اسم قاعدة البيانات: اسم القاعدة الجديدة. في SQLite اكتب مسار الملف.

اسم المستخدم وكلمة المرور: الحساب الذي يصل إلى تلك القاعدة. إذا تركت كلمة المرور فارغة تبقى القديمة.

اختبار الاتصال يتحقق فقط من نجاح الاتصال. لا ينقل البيانات بعد.

## فصل المتجر خطوة بخطوة

هذا العمل ينقل جداول المتجر الخاصة إلى قاعدة منفصلة. المنتجات والمقالات والمستخدمون والإعدادات تبقى على قاعدة ووردبريس حتى لا يتعطل المتجر.

1. اطلب من المستضيف إنشاء قاعدة فارغة للمتجر وإعطاءك الاسم والمستخدم وكلمة المرور.
2. افتح تبويب فصل المتجر. أدخل البيانات. اضغط اختبار الاتصال. إذا نجح فاحفظ. لا تفعّل فصل المتجر بعد.
3. افتح تبويب نسخ البيانات. اضغط تجربة فصل المتجر. يجب أن ترى عدد الجداول والصفوف بلا أخطاء.
4. إذا كانت التجربة جيدة فاضغط نسخ جداول المتجر وانتظر حتى ينتهي.
5. ارجع إلى فصل المتجر. فعّل تشغيل فصل المتجر. اترك خيار الجداول السابقة مفعّلاً. احفظ.
6. افتح بنفسك منتجاً وسلة الشراء والصفحة الرئيسية. ثم شغّل فحص السلامة.

## تغيير قاعدة البيانات الرئيسية خطوة بخطوة

هذا العمل ينسخ كل بيانات الموقع إلى القاعدة الجديدة. حتى تشغيل المحرك الجديد يبقى الموقع يقرأ القاعدة السابقة.

1. أنشئ قاعدة الوجهة الفارغة. خذ نسخة احتياطية من الموقع والقاعدة الحاليين.
2. افتح تبويب تغيير قاعدة البيانات. أدخل المحرك وبيانات الوجهة. اختبر الاتصال واحفظ. لا تشغّل المحرك الجديد بعد.
3. في نسخ البيانات اضغط أولاً تجربة تغيير قاعدة البيانات الرئيسية. إذا لم يظهر خطأ فاضغط نسخ كل البيانات إلى قاعدة البيانات الجديدة.
4. ارجع، فعّل تشغيل المحرك الجديد، ثم احفظ.
5. اخرج من لوحة التحكم ثم ادخل من جديد. افتح الصفحة الرئيسية. ثم شغّل فحص السلامة.

## كيف تعرف أن العمل نجح؟

الأخضر يعني أن الأعمال الأساسية اكتملت. الأصفر يعني أن الخادم لم يستطع فتح الصفحة من داخله؛ افتح الصفحة الرئيسية وتسجيل الدخول ولوحة التحكم في المتصفح.

الأحمر يعني أن بعض الأعمال فشلت. اضغط الرجوع إلى الحالة السابقة. هذا الزر يوقف المحرك والفصل ولا يحذف البيانات المنسوخة.

بعد الرجوع شغّل الفحص مرة أخرى حتى يصبح أخضر. ثم ابحث عن السبب؛ غالباً بيانات اتصال خاطئة أو نسخ غير مكتمل.

إذا لم تفتح لوحة التحكم أصلاً فاطلب من المستضيف تغيير اسم الملف wp-content/db.php مؤقتاً حتى يعود ووردبريس إلى القاعدة المعتادة.

## أي محرك تختار؟

للموقع الحي، MySQL / MariaDB هو الخيار الأكثر أماناً، خاصة إذا فُصل المتجر أيضاً وكان الطرفان MySQL على الخادم نفسه.

PostgreSQL وSQLite وSQL Server تحتاج إضافة PHP الخاصة بذلك المحرك. إذا فشل اختبار الاتصال فاسأل المستضيف أولاً إن كانت الإضافة مثبتة.

في SQLite يكون اسم قاعدة البيانات مسار ملف. مثال: wp-content/hamta-wp.sqlite داخل مجلد الموقع.

MongoDB ينفذ جزءاً محدوداً فقط من أوامر ووردبريس. لا يُنصح به لمتجر حي.

إذا كان محرك المتجر مختلفاً عن ووردبريس ففعّل خيار المحرك المختلف وجرّب أولاً على نسخة تجريبية.

## ما الذي يجب تجنبه

لا تحذف قاعدة البيانات أو الجداول السابقة قبل أن يصبح الفحص أخضر.

لا تشغّل المحرك قبل النسخ الحقيقي؛ سيتصل الموقع بقاعدة فارغة.

لا تضع كلمة مرور قاعدة البيانات في بريد عام أو في git.

إذا كان ملف db.php تابعاً لإضافة أخرى فلا تحذفه يدوياً؛ خذ نسخة احتياطية أولاً.

لا تبدأ الفصل على الموقع الحي بلا نسخة تجريبية وبلا نسخة احتياطية.

## نصب / Install / التثبيت

پوشه را در `wp-content/plugins/multi-database-manager` بگذارید و افزونه را فعال کنید.

Put the folder in `wp-content/plugins/multi-database-manager` and activate the plugin.

ضع المجلد في `wp-content/plugins/multi-database-manager` ثم فعّل الإضافة.

ریپو:

https://github.com/megavegas/multi-database-manager
