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
    'dash'     => 'وضعیت',
    'primary'  => 'دیتابیس اصلی',
    'woo'      => 'جداسازی ووکامرس',
    'migrate'  => 'انتقال',
);
$dropin = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/db.php' : '';
$dropinOk = $dropin && is_readable($dropin) && strpos((string) file_get_contents($dropin), 'HAMTA_DB_ENGINE_DROPIN') !== false;
?>
<div class="wrap hamta-db" dir="rtl">
    <h1>موتور دیتابیس همتا</h1>
    <p class="hamta-db-lead">وردپرس از لایهٔ drop-in به موتور انتخابی وصل می‌شود. جداسازی فروشگاه روی جدول‌های اختصاصی ووکامرس است، نه جابه‌جایی پست‌تایپ.</p>

    <?php if ($notice) : ?>
        <div class="notice notice-success"><p><?php echo esc_html($notice); ?></p></div>
    <?php endif; ?>

    <nav class="hamta-db-tabs">
        <?php foreach ($tabs as $id => $label) : ?>
            <a class="<?php echo $tab === $id ? 'is-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=hamta-db-engine&tab=' . $id)); ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'dash') : ?>
        <section class="hamta-db-card">
            <h2>وضعیت اجرا</h2>
            <ul class="hamta-db-status">
                <li>موتور فعال: <?php echo !empty($cfg['enabled']) ? 'بله' : 'خیر'; ?></li>
                <li>drop-in: <?php echo $dropinOk ? 'نصب شده' : 'نصب نشده'; ?></li>
                <li>دیتابیس اصلی: <?php echo esc_html($cfg['primary']['engine'] . ' / ' . $cfg['primary']['database']); ?></li>
                <li>فروشگاه جدا: <?php echo !empty($cfg['domains']['commerce']['enabled']) ? 'بله' : 'خیر'; ?></li>
            </ul>
            <p>پس از ذخیره، یک‌بار از پیشخوان خارج شوید و دوباره وارد شوید تا drop-in بارگذاری شود.</p>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'primary' || $tab === 'woo') : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="hamta-db-card">
            <?php wp_nonce_field('hamta_db_engine_save'); ?>
            <input type="hidden" name="action" value="hamta_db_engine_save">
            <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">

            <label class="hamta-db-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($cfg['enabled'])); ?>> فعال‌سازی موتور (بارگذاری db.php)</label>

            <?php if ($tab === 'primary') : ?>
                <h2>دیتابیس اصلی وردپرس</h2>
                <p>اگر موتور را عوض کنید، اول انتقال را در حالت آزمایش اجرا کنید، بعد داده را کپی کنید، بعد موتور را ذخیره کنید.</p>
                <?php $thisConn = $cfg['primary']; $pfx = 'primary'; include __DIR__ . '/conn-fields.php'; ?>
            <?php else : ?>
                <h2>دامنهٔ فروشگاه</h2>
                <p>جدول‌های <code>wc_*</code>، <code>woocommerce_*</code>، سفارش HPOS و Action Scheduler به این اتصال می‌روند. نوشته، کاربر و ترم روی هسته می‌مانند.</p>
                <label class="hamta-db-check"><input type="checkbox" name="commerce_enabled" value="1" <?php checked(!empty($cfg['domains']['commerce']['enabled'])); ?>> جداسازی ووکامرس فعال باشد</label>
                <label class="hamta-db-check"><input type="checkbox" name="keep_source_tables" value="1" <?php checked(!empty($cfg['split']['keep_source_tables'])); ?>> جدول مبدأ تا تأیید نهایی حذف نشود</label>
                <label class="hamta-db-check"><input type="checkbox" name="allow_cross_engine" value="1" <?php checked(!empty($cfg['split']['allow_cross_engine'])); ?>> اجازهٔ موتور متفاوت برای فروشگاه</label>
                <?php $thisConn = $cfg['domains']['commerce']; $pfx = 'commerce'; include __DIR__ . '/conn-fields.php'; ?>
            <?php endif; ?>

            <?php if ($tab === 'primary') : ?>
                <input type="hidden" name="commerce_enabled" value="<?php echo !empty($cfg['domains']['commerce']['enabled']) ? '1' : ''; ?>">
                <input type="hidden" name="commerce_engine" value="<?php echo esc_attr($cfg['domains']['commerce']['engine']); ?>">
                <input type="hidden" name="commerce_host" value="<?php echo esc_attr($cfg['domains']['commerce']['host']); ?>">
                <input type="hidden" name="commerce_port" value="<?php echo esc_attr($cfg['domains']['commerce']['port']); ?>">
                <input type="hidden" name="commerce_database" value="<?php echo esc_attr($cfg['domains']['commerce']['database']); ?>">
                <input type="hidden" name="commerce_username" value="<?php echo esc_attr($cfg['domains']['commerce']['username']); ?>">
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
            <h2>انتقال داده</h2>
            <p>ابتدا حالت آزمایش را اجرا کنید. کپی واقعی جدول مبدأ را پاک نمی‌کند.</p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="commerce" data-dry="1">آزمایش جداسازی ووکامرس</button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="commerce" data-dry="0">کپی جدول‌های ووکامرس</button>
            </p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="primary" data-dry="1">آزمایش انتقال دیتابیس اصلی</button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="primary" data-dry="0">کپی همهٔ جدول‌ها به مقصد اصلی</button>
            </p>
            <pre class="hamta-db-migrate-out" hidden></pre>
        </section>
    <?php endif; ?>
</div>
