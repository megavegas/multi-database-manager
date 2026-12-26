<?php
/**
 * @var array $thisConn
 * @var string $pfx
 * @var array $engines
 */
if (!defined('ABSPATH')) {
    exit;
}
$t = static function ($key) {
    return \HamtaDbEngine\I18n::t($key);
};
?>
<div class="hamta-db-grid">
    <label><?php echo esc_html($t('engine')); ?>
        <select class="hamta-db-select" name="<?php echo esc_attr($pfx); ?>_engine" data-port-target="<?php echo esc_attr($pfx); ?>_port">
            <?php foreach ($engines as $id => $label) : ?>
                <option value="<?php echo esc_attr($id); ?>" <?php selected($thisConn['engine'], $id); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label><?php echo esc_html($t('host')); ?>
        <input type="text" name="<?php echo esc_attr($pfx); ?>_host" value="<?php echo esc_attr($thisConn['host']); ?>">
    </label>
    <label><?php echo esc_html($t('port')); ?>
        <input type="number" id="<?php echo esc_attr($pfx); ?>_port" name="<?php echo esc_attr($pfx); ?>_port" value="<?php echo esc_attr($thisConn['port']); ?>">
    </label>
    <label><?php echo esc_html($t('database')); ?>
        <input type="text" name="<?php echo esc_attr($pfx); ?>_database" value="<?php echo esc_attr($thisConn['database']); ?>">
    </label>
    <label><?php echo esc_html($t('username')); ?>
        <input type="text" name="<?php echo esc_attr($pfx); ?>_username" value="<?php echo esc_attr($thisConn['username']); ?>">
    </label>
    <label><?php echo esc_html($t('password')); ?>
        <input type="password" name="<?php echo esc_attr($pfx); ?>_password" value="" placeholder="<?php echo esc_attr($t('password_ph')); ?>" autocomplete="new-password">
    </label>
</div>
