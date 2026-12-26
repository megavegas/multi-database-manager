<?php
$root = dirname(__DIR__);
$dir  = $root . '/docs/help';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

$helps = array();
foreach (array('fa', 'en', 'ar') as $lang) {
    $pack = include $root . '/src/lang/' . $lang . '.php';
    $s    = $pack['strings'];
    $out  = '# ' . $s['help_h'] . "\n\n";
    $out .= $s['help_lead'] . "\n\n";
    $out .= $s['lead'] . "\n\n";
    foreach ($pack['help'] as $section) {
        $out .= '## ' . $section['title'] . "\n\n";
        foreach ($section['paras'] as $para) {
            $out .= $para . "\n\n";
        }
        if (!empty($section['steps'])) {
            $i = 1;
            foreach ($section['steps'] as $step) {
                $out .= $i . '. ' . $step . "\n";
                $i++;
            }
            $out .= "\n";
        }
    }
    file_put_contents($dir . '/' . $lang . '.md', $out);
    $helps[$lang] = $out;
    echo $lang . ' ' . strlen($out) . "\n";
}

$readme  = "# Multi Database Manager\n\n";
$readme .= "راهنمای کار با پنل، به سه زبان. اول زبان را انتخاب کنید.\n\n";
$readme .= "Help for using the panel, in three languages. Choose a language first.\n\n";
$readme .= "دليل استخدام اللوحة بثلاث لغات. اختر اللغة أولاً.\n\n";
$readme .= "- [فارسی](docs/help/fa.md)\n";
$readme .= "- [English](docs/help/en.md)\n";
$readme .= "- [العربية](docs/help/ar.md)\n\n";
$readme .= "صفحهٔ اول همین مخزن خود راهنماست. متن کامل هر زبان پایین آمده است.\n\n";
$readme .= "## فارسی\n\n";
$readme .= preg_replace('/^# .+\n+/', '', $helps['fa']);
$readme .= "## English\n\n";
$readme .= preg_replace('/^# .+\n+/', '', $helps['en']);
$readme .= "## العربية\n\n";
$readme .= preg_replace('/^# .+\n+/', '', $helps['ar']);
$readme .= "## نصب / Install / التثبيت\n\n";
$readme .= "پوشه را در `wp-content/plugins/multi-database-manager` بگذارید و افزونه را فعال کنید.\n\n";
$readme .= "Put the folder in `wp-content/plugins/multi-database-manager` and activate the plugin.\n\n";
$readme .= "ضع المجلد في `wp-content/plugins/multi-database-manager` ثم فعّل الإضافة.\n\n";
$readme .= "ریپو:\n\n";
$readme .= "https://github.com/megavegas/multi-database-manager\n";
file_put_contents($root . '/README.md', $readme);
echo 'readme ' . strlen($readme) . "\n";
