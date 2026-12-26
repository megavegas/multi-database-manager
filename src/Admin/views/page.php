<?php
/**
 * @var array $cfg
 * @var array $engines
 * @var string $tab
 * @var string $notice
 */
if (!defined('ABSPATH')) {
    exit;
}
$tabs = array(
    'check'    => 'بررسی سلامت',
    'woo'      => 'جداسازی فروشگاه',
    'primary'  => 'تعویض دیتابیس',
    'migrate'  => 'کپی داده‌ها',
);
$dropin = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/db.php' : '';
$dropinOk = $dropin && is_readable($dropin) && strpos((string) file_get_contents($dropin), 'HAMTA_DB_ENGINE_DROPIN') !== false;
$last = isset($cfg['verify']['last']) ? $cfg['verify']['last'] : null;
?>
<div class="wrap hamta-db" dir="rtl">
    <h1>موتور دیتابیس</h1>
    <p class="hamta-db-lead">لازم نیست برنامه‌نویس باشید. کار را مرحله‌به‌مرحله انجام دهید. در پایان دکمهٔ بررسی را بزنید. اگر سبز شد، سایت درست کار می‌کند. اگر قرمز شد، برگشت به حالت قبل را بزنید.</p>

    <?php if ($notice) : ?>
        <div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div>
    <?php endif; ?>

    <nav class="hamta-db-tabs">
        <?php foreach ($tabs as $id => $label) : ?>
            <a class="<?php echo $tab === $id ? 'is-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=hamta-db-engine&tab=' . $id)); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'check') : ?>
        <section class="hamta-db-card">
            <h2>آیا سایت درست کار می‌کند؟</h2>
            <p>این دکمه صفحه اصلی، ورود، پیشخوان، خواندن نوشته و در صورت وجود ووکامرس فروشگاه را امتحان می‌کند.</p>
            <ol class="hamta-db-guide">
                <li>خودتان صفحه اصلی سایت را در مرورگر باز کنید.</li>
                <li>یک‌بار از سایت خارج شوید و دوباره وارد پیشخوان شوید.</li>
                <li>اگر فروشگاه دارید، یک محصول و سبد خرید را باز کنید.</li>
                <li>بعد همین دکمهٔ بررسی را بزنید.</li>
            </ol>
            <p>
                <button type="button" class="button button-primary button-hero hamta-db-verify">بررسی کن سایت درست کار می‌کند</button>
                <button type="button" class="button hamta-db-rollback">برگشت به حالت قبل</button>
            </p>
            <div class="hamta-db-verify-out">
                <?php if (is_array($last)) : ?>
                    <div class="hamta-db-banner <?php echo !empty($last['ok']) ? 'is-ok' : 'is-bad'; ?>">
                        <strong><?php echo esc_html($last['title']); ?></strong>
                        <p><?php echo esc_html($last['summary']); ?></p>
                    </div>
                    <ul class="hamta-db-steps">
                        <?php foreach ($last['steps'] as $step) : ?>
                            <li class="<?php echo !empty($step['ok']) ? 'is-ok' : (!empty($step['skip']) ? 'is-skip' : 'is-bad'); ?>">
                                <strong><?php echo esc_html($step['title']); ?></strong>
                                <span><?php echo esc_html($step['detail']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p>هنوز بررسی انجام نشده است.</p>
                <?php endif; ?>
            </div>
        </section>
        <section class="hamta-db-card">
            <h2>وضعیت فعلی</h2>
            <ul class="hamta-db-status">
                <li>موتور جدید: <?php echo !empty($cfg['enabled']) ? 'روشن' : 'خاموش'; ?></li>
                <li>فایل اتصال ویژه: <?php echo $dropinOk ? 'نصب شده' : 'نصب نشده'; ?></li>
                <li>جداسازی فروشگاه: <?php echo !empty($cfg['domains']['commerce']['enabled']) ? 'روشن' : 'خاموش'; ?></li>
            </ul>
            <p>تا وقتی بررسی سبز نشده، دیتابیس قبلی را پاک نکنید.</p>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'primary' || $tab === 'woo') : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="hamta-db-card">
            <?php wp_nonce_field('hamta_db_engine_save'); ?>
            <input type="hidden" name="action" value="hamta_db_engine_save">
            <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">

            <label class="hamta-db-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($cfg['enabled'])); ?>> موتور جدید روشن باشد</label>

            <?php if ($tab === 'primary') : ?>
                <h2>تعویض دیتابیس اصلی</h2>
                <ol class="hamta-db-guide">
                    <li>مشخصات دیتابیس جدید را وارد کنید و تست اتصال را بزنید.</li>
                    <li>در زبانه کپی داده‌ها، اول آزمایش را اجرا کنید.</li>
                    <li>اگر آزمایش خوب بود، کپی واقعی را بزنید.</li>
                    <li>موتور جدید را روشن کنید و ذخیره کنید.</li>
                    <li>بررسی سلامت را بزنید. اگر قرمز شد، برگشت به حالت قبل را بزنید.</li>
                </ol>
                <?php $thisConn = $cfg['primary']; $pfx = 'primary'; include __DIR__ . '/conn-fields.php'; ?>
            <?php else : ?>
                <h2>جداسازی فروشگاه از وردپرس</h2>
                <ol class="hamta-db-guide">
                    <li>یک دیتابیس خالی برای فروشگاه بسازید و مشخصات را ذخیره کنید.</li>
                    <li>در زبانه کپی داده‌ها، اول آزمایش جداسازی را بزنید.</li>
                    <li>اگر آزمایش خوب بود، کپی جدول‌های فروشگاه را بزنید.</li>
                    <li>تیک جداسازی را بزنید و ذخیره کنید.</li>
                    <li>بررسی سلامت را بزنید. محصول، سفارش و صفحه اصلی باید سبز شوند.</li>
                </ol>
                <label class="hamta-db-check"><input type="checkbox" name="commerce_enabled" value="1" <?php checked(!empty($cfg['domains']['commerce']['enabled'])); ?>> جداسازی فروشگاه روشن باشد</label>
                <label class="hamta-db-check"><input type="checkbox" name="keep_source_tables" value="1" <?php checked(!empty($cfg['split']['keep_source_tables'])); ?>> جدول‌های قبلی تا تأیید نهایی پاک نشوند</label>
                <label class="hamta-db-check"><input type="checkbox" name="allow_cross_engine" value="1" <?php checked(!empty($cfg['split']['allow_cross_engine'])); ?>> اگر موتور فروشگاه با وردپرس فرق دارد، این را روشن کنید</label>
                <?php $thisConn = $cfg['domains']['commerce']; $pfx = 'commerce'; include __DIR__ . '/conn-fields.php'; ?>
            <?php endif; ?>

            <?php if ($tab === 'primary') : ?>
                <input type="hidden" name="commerce_enabled" value="<?php echo !empty($cfg['domains']['commerce']['enabled']) ? '1' : ''; ?>">
                <input type="hidden" name="commerce_engine" value="<?php echo esc_attr($cfg['domains']['commerce']['engine']); ?>">
                <input type="hidden" name="commerce_host" value="<?php echo esc_attr($cfg['domains']['commerce']['host']); ?>">
                <input type="hidden" name="commerce_port" value="<?php echo esc_attr($cfg['domains']['commerce']['port']); ?>">
                <input type="hidden" name="commerce_database" value="<?php echo esc_attr($cfg['domains']['commerce']['database']); ?>">
                <input type="hidden" name="commerce_username" value="<?php echo esc_attr($cfg['domains']['commerce']['username']); ?>">
                <input type="hidden" name="keep_source_tables" value="<?php echo !empty($cfg['split']['keep_source_tables']) ? '1' : ''; ?>">
                <input type="hidden" name="allow_cross_engine" value="<?php echo !empty($cfg['split']['allow_cross_engine']) ? '1' : ''; ?>">
            <?php else : ?>
                <input type="hidden" name="primary_engine" value="<?php echo esc_attr($cfg['primary']['engine']); ?>">
                <input type="hidden" name="primary_host" value="<?php echo esc_attr($cfg['primary']['host']); ?>">
                <input type="hidden" name="primary_port" value="<?php echo esc_attr($cfg['primary']['port']); ?>">
                <input type="hidden" name="primary_database" value="<?php echo esc_attr($cfg['primary']['database']); ?>">
                <input type="hidden" name="primary_username" value="<?php echo esc_attr($cfg['primary']['username']); ?>">
            <?php endif; ?>

            <p>
                <button type="button" class="button hamta-db-test" data-which="<?php echo $tab === 'woo' ? 'commerce' : 'primary'; ?>">تست اتصال</button>
                <button type="submit" class="button button-primary">ذخیره</button>
            </p>
            <p class="hamta-db-test-out" hidden></p>
        </form>
    <?php endif; ?>

    <?php if ($tab === 'migrate') : ?>
        <section class="hamta-db-card">
            <h2>کپی داده‌ها</h2>
            <p>اول آزمایش را بزنید. آزمایش چیزی را عوض نمی‌کند. بعد کپی واقعی را بزنید. جدول قبلی پاک نمی‌شود.</p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="commerce" data-dry="1">آزمایش جداسازی فروشگاه</button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="commerce" data-dry="0">کپی جدول‌های فروشگاه</button>
            </p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="primary" data-dry="1">آزمایش تعویض دیتابیس اصلی</button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="primary" data-dry="0">کپی همه داده‌ها به دیتابیس جدید</button>
            </p>
            <div class="hamta-db-migrate-out" hidden></div>
        </section>
    <?php endif; ?>
</div>
