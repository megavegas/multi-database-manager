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
$t = static function ($key, $vars = array()) {
    return \HamtaDbEngine\I18n::t($key, $vars);
};
$tabs = array(
    'check'    => $t('tab_check'),
    'woo'      => $t('tab_woo'),
    'primary'  => $t('tab_primary'),
    'migrate'  => $t('tab_migrate'),
    'help'     => $t('tab_help'),
);
$dropin = defined('WP_CONTENT_DIR') ? WP_CONTENT_DIR . '/db.php' : '';
$dropinOk = $dropin && is_readable($dropin) && strpos((string) file_get_contents($dropin), 'HAMTA_DB_ENGINE_DROPIN') !== false;
$last = isset($cfg['verify']['last']) ? $cfg['verify']['last'] : null;
$dir = \HamtaDbEngine\I18n::dir();
$lang = \HamtaDbEngine\I18n::lang();
?>
<div class="wrap hamta-db" dir="<?php echo esc_attr($dir); ?>">
    <h1><?php echo esc_html($t('page_title')); ?></h1>
    <p class="hamta-db-lead"><?php echo esc_html($t('lead')); ?></p>

    <form method="get" class="hamta-db-lang" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="hamta-db-engine">
        <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">
        <label><?php echo esc_html($t('lang_label')); ?>
            <select class="hamta-db-select" name="ui_lang" onchange="this.form.submit()">
                <?php foreach (\HamtaDbEngine\I18n::langs() as $id => $label) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($lang, $id); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </form>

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
            <h2><?php echo esc_html($t('check_h')); ?></h2>
            <p><?php echo esc_html($t('check_p')); ?></p>
            <ol class="hamta-db-guide">
                <li><?php echo esc_html($t('check_s1')); ?></li>
                <li><?php echo esc_html($t('check_s2')); ?></li>
                <li><?php echo esc_html($t('check_s3')); ?></li>
                <li><?php echo esc_html($t('check_s4')); ?></li>
            </ol>
            <p>
                <button type="button" class="button button-primary button-hero hamta-db-verify"><?php echo esc_html($t('btn_verify')); ?></button>
                <button type="button" class="button hamta-db-rollback"><?php echo esc_html($t('btn_rollback')); ?></button>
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
                    <p><?php echo esc_html($t('not_checked')); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <section class="hamta-db-card">
            <h2><?php echo esc_html($t('status_h')); ?></h2>
            <ul class="hamta-db-status">
                <li><?php echo esc_html($t('status_engine')); ?>: <?php echo !empty($cfg['enabled']) ? esc_html($t('engine_on')) : esc_html($t('engine_off')); ?></li>
                <li><?php echo esc_html($t('status_dropin')); ?>: <?php echo $dropinOk ? esc_html($t('dropin_on')) : esc_html($t('dropin_off')); ?></li>
                <li><?php echo esc_html($t('status_split')); ?>: <?php echo !empty($cfg['domains']['commerce']['enabled']) ? esc_html($t('engine_on')) : esc_html($t('engine_off')); ?></li>
            </ul>
            <p><?php echo esc_html($t('keep_old_db')); ?></p>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'primary' || $tab === 'woo') : ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="hamta-db-card">
            <?php wp_nonce_field('hamta_db_engine_save'); ?>
            <input type="hidden" name="action" value="hamta_db_engine_save">
            <input type="hidden" name="tab" value="<?php echo esc_attr($tab); ?>">

            <label class="hamta-db-check"><input type="checkbox" name="enabled" value="1" <?php checked(!empty($cfg['enabled'])); ?>> <?php echo esc_html($t('enabled_label')); ?></label>

            <?php if ($tab === 'primary') : ?>
                <h2><?php echo esc_html($t('primary_h')); ?></h2>
                <ol class="hamta-db-guide">
                    <li><?php echo esc_html($t('primary_s1')); ?></li>
                    <li><?php echo esc_html($t('primary_s2')); ?></li>
                    <li><?php echo esc_html($t('primary_s3')); ?></li>
                    <li><?php echo esc_html($t('primary_s4')); ?></li>
                    <li><?php echo esc_html($t('primary_s5')); ?></li>
                </ol>
                <?php $thisConn = $cfg['primary']; $pfx = 'primary'; include __DIR__ . '/conn-fields.php'; ?>
            <?php else : ?>
                <h2><?php echo esc_html($t('woo_h')); ?></h2>
                <ol class="hamta-db-guide">
                    <li><?php echo esc_html($t('woo_s1')); ?></li>
                    <li><?php echo esc_html($t('woo_s2')); ?></li>
                    <li><?php echo esc_html($t('woo_s3')); ?></li>
                    <li><?php echo esc_html($t('woo_s4')); ?></li>
                    <li><?php echo esc_html($t('woo_s5')); ?></li>
                </ol>
                <label class="hamta-db-check"><input type="checkbox" name="commerce_enabled" value="1" <?php checked(!empty($cfg['domains']['commerce']['enabled'])); ?>> <?php echo esc_html($t('commerce_on')); ?></label>
                <label class="hamta-db-check"><input type="checkbox" name="keep_source_tables" value="1" <?php checked(!empty($cfg['split']['keep_source_tables'])); ?>> <?php echo esc_html($t('keep_tables')); ?></label>
                <label class="hamta-db-check"><input type="checkbox" name="allow_cross_engine" value="1" <?php checked(!empty($cfg['split']['allow_cross_engine'])); ?>> <?php echo esc_html($t('cross_engine')); ?></label>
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
                <button type="button" class="button hamta-db-test" data-which="<?php echo $tab === 'woo' ? 'commerce' : 'primary'; ?>"><?php echo esc_html($t('test')); ?></button>
                <button type="submit" class="button button-primary"><?php echo esc_html($t('save')); ?></button>
            </p>
            <p class="hamta-db-test-out" hidden></p>
        </form>
    <?php endif; ?>

    <?php if ($tab === 'migrate') : ?>
        <section class="hamta-db-card">
            <h2><?php echo esc_html($t('migrate_h')); ?></h2>
            <p><?php echo esc_html($t('migrate_p')); ?></p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="commerce" data-dry="1"><?php echo esc_html($t('dry_woo')); ?></button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="commerce" data-dry="0"><?php echo esc_html($t('copy_woo')); ?></button>
            </p>
            <p>
                <button type="button" class="button hamta-db-migrate" data-mode="primary" data-dry="1"><?php echo esc_html($t('dry_primary')); ?></button>
                <button type="button" class="button button-primary hamta-db-migrate" data-mode="primary" data-dry="0"><?php echo esc_html($t('copy_primary')); ?></button>
            </p>
            <div class="hamta-db-migrate-out" hidden></div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'help') : ?>
        <section class="hamta-db-card">
            <h2><?php echo esc_html($t('help_h')); ?></h2>
            <p><?php echo esc_html($t('help_lead')); ?></p>
            <nav class="hamta-db-help-toc">
                <?php foreach (\HamtaDbEngine\I18n::help() as $section) : ?>
                    <a href="#hamta-help-<?php echo esc_attr($section['id']); ?>"><?php echo esc_html($section['title']); ?></a>
                <?php endforeach; ?>
            </nav>
        </section>
        <?php foreach (\HamtaDbEngine\I18n::help() as $section) : ?>
            <section class="hamta-db-card" id="hamta-help-<?php echo esc_attr($section['id']); ?>">
                <h2><?php echo esc_html($section['title']); ?></h2>
                <?php foreach ($section['paras'] as $para) : ?>
                    <p><?php echo esc_html($para); ?></p>
                <?php endforeach; ?>
                <?php if (!empty($section['steps'])) : ?>
                    <ol class="hamta-db-guide">
                        <?php foreach ($section['steps'] as $step) : ?>
                            <li><?php echo esc_html($step); ?></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <?php if (!empty($section['tab']) && $section['tab'] !== 'help') : ?>
                    <p><a class="button" href="<?php echo esc_url(admin_url('admin.php?page=hamta-db-engine&tab=' . $section['tab'])); ?>"><?php echo esc_html($t('help_open')); ?></a></p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
