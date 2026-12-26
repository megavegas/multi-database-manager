<?php
/**
 * @var array $thisConn
 * @var string $pfx
 * @var array $engines
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="hamta-db-grid">
    <label>موتور
        <select class="hamta-db-select" name="<?php echo esc_attr($pfx); ?>_engine" data-port-target="<?php echo esc_attr($pfx); ?>_port">
            <?php foreach ($engines as $id => $label) : ?>
                <option value="<?php echo esc_attr($id); ?>" <?php selected($thisConn['engine'], $id); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>میزبان
        <input type="text" name="<?php echo esc_attr($pfx); ?>_host" value="<?php echo esc_attr($thisConn['host']); ?>">
    </label>
    <label>پورت
        <input type="number" id="<?php echo esc_attr($pfx); ?>_port" name="<?php echo esc_attr($pfx); ?>_port" value="<?php echo esc_attr($thisConn['port']); ?>">
    </label>
    <label>نام دیتابیس یا فایل SQLite
        <input type="text" name="<?php echo esc_attr($pfx); ?>_database" value="<?php echo esc_attr($thisConn['database']); ?>">
    </label>
    <label>نام کاربری
        <input type="text" name="<?php echo esc_attr($pfx); ?>_username" value="<?php echo esc_attr($thisConn['username']); ?>">
    </label>
    <label>رمز
        <input type="password" name="<?php echo esc_attr($pfx); ?>_password" value="" placeholder="خالی = بدون تغییر" autocomplete="new-password">
    </label>
</div>
