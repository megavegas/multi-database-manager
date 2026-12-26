<?php
/**
 * زبان پنل و هلپ — فارسی، انگلیسی، عربی.
 *
 * @package HamtaDbEngine
 */

namespace HamtaDbEngine;

final class I18n
{
    /** @var string */
    private static $lang = '';

    /** @var array|null */
    private static $pack = null;

    public static function langs()
    {
        return array(
            'fa' => 'فارسی',
            'en' => 'English',
            'ar' => 'العربية',
        );
    }

    public static function boot($lang = '')
    {
        $allowed = array_keys(self::langs());
        if ($lang === '' || !in_array($lang, $allowed, true)) {
            $cfg  = ConfigStore::load();
            $lang = isset($cfg['ui_lang']) ? (string) $cfg['ui_lang'] : '';
        }
        if ($lang === '' || !in_array($lang, $allowed, true)) {
            $lang = self::fromWpLocale();
        }
        self::$lang = $lang;
        self::$pack = null;
        return self::$lang;
    }

    public static function lang()
    {
        if (self::$lang === '') {
            self::boot();
        }
        return self::$lang;
    }

    public static function dir()
    {
        return self::lang() === 'en' ? 'ltr' : 'rtl';
    }

    public static function t($key, array $vars = array())
    {
        $pack = self::pack();
        $text = isset($pack['strings'][$key]) ? $pack['strings'][$key] : '';
        if ($text === '' && self::lang() !== 'fa') {
            $fa = self::load('fa');
            $text = isset($fa['strings'][$key]) ? $fa['strings'][$key] : $key;
        }
        if ($text === '') {
            $text = $key;
        }
        foreach ($vars as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }
        return $text;
    }

    public static function help()
    {
        $pack = self::pack();
        return isset($pack['help']) && is_array($pack['help']) ? $pack['help'] : array();
    }

    public static function js()
    {
        $keys = array(
            'search',
            'test_ok',
            'test_fail',
            'working',
            'work_fail',
            'errors',
            'checking',
            'verify_fail',
            'rollback_confirm',
            'done',
        );
        $out = array();
        foreach ($keys as $key) {
            $out[$key] = self::t('js_' . $key);
        }
        return $out;
    }

    public static function saveLang($lang)
    {
        $lang = sanitize_key($lang);
        if (!isset(self::langs()[$lang])) {
            return false;
        }
        $cfg = ConfigStore::load();
        $cfg['ui_lang'] = $lang;
        ConfigStore::save($cfg);
        self::boot($lang);
        return true;
    }

    private static function pack()
    {
        if (self::$pack === null) {
            self::$pack = self::load(self::lang());
        }
        return self::$pack;
    }

    private static function load($lang)
    {
        $file = __DIR__ . '/lang/' . $lang . '.php';
        if (!is_readable($file)) {
            return array('strings' => array(), 'help' => array());
        }
        $data = include $file;
        return is_array($data) ? $data : array('strings' => array(), 'help' => array());
    }

    private static function fromWpLocale()
    {
        $locale = function_exists('get_user_locale') ? get_user_locale() : (function_exists('get_locale') ? get_locale() : 'fa_IR');
        $locale = strtolower((string) $locale);
        if (strpos($locale, 'fa') === 0) {
            return 'fa';
        }
        if (strpos($locale, 'ar') === 0) {
            return 'ar';
        }
        return 'en';
    }
}
