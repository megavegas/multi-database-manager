<?php
$root = dirname(__DIR__);
$dir  = $root . '/docs/help';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}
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
    echo $lang . ' ' . strlen($out) . "\n";
}
