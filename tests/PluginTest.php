<?php

/**
 * Runs the plugin on top of the real Bludit plugin base class, with no site:
 * BLUDIT_ROOT=/path/to/bludit php tests/PluginTest.php
 */

$root = getenv('BLUDIT_ROOT');

if (!$root || !is_file($root . '/bl-kernel/abstract/plugin.class.php')) {
    echo 'Set BLUDIT_ROOT to a Bludit download.' . PHP_EOL;
    exit(2);
}

$work = sys_get_temp_dir() . '/grades-reviews-bludit-test';
@mkdir($work . '/databases', 0777, true);
array_map('unlink', glob($work . '/databases/*/db.php') ?: []);

define('BLUDIT', true);
define('DS', DIRECTORY_SEPARATOR);
define('BLUDIT_VERSION', '3.16.2');
define('CHARSET', 'UTF-8');
define('PATH_PLUGINS', dirname(__DIR__, 2) . DS);
define('PATH_PLUGINS_DATABASES', $work . DS . 'databases' . DS);
define('PATH_WORKSPACES', $work . DS);
define('DOMAIN_PLUGINS', 'https://example.com/bl-plugins/');
define('HTML_PATH_PLUGINS', '/bl-plugins/');
define('LOG_SEP', ' | ');
define('LOG_TYPE_ERROR', '[ERROR]');
define('LOG_TYPE_INFO', '[INFO]');
define('PATH_LOG', $work . DS);
define('LOG_FILE', $work . DS . 'log.txt');
define('DEBUG_MODE', false);
define('DEBUG_TYPE', 'INFO');
define('DIR_PERMISSIONS', 0755);
define('JSON', true);

foreach (['sanitize', 'log', 'text', 'filesystem', 'valid'] as $helper) {
    if (is_file($file = $root . '/bl-kernel/helpers/' . $helper . '.class.php')) {
        require_once $file;
    }
}
require_once $root . '/bl-kernel/abstract/dbjson.class.php';
require_once $root . '/bl-kernel/abstract/plugin.class.php';
$declaredBefore = get_declared_classes();
require __DIR__ . '/../plugin.php';
$declaredByPlugin = array_values(array_diff(get_declared_classes(), $declaredBefore));

$failures = 0;
$check = static function (string $name, bool $ok) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
};
$loader = '<script src="https://app.grades.com/embed/widget.js" defer></script>';

// Bludit makes a plugin out of every class declared while it loads plugin.php.
$check('plugin.php declares only the plugin class', $declaredByPlugin === ['pluginGradesReviews']);

$plugin = new pluginGradesReviews();
$check('plugin reads its metadata', $plugin->author() === 'Grades.com' && $plugin->version() === '1.0.1');
$check('plugin is compatible with this Bludit version', $plugin->isCompatible());
$check('nothing printed before setup', $plugin->pageEnd() === '' && $plugin->siteSidebar() === '' && $plugin->siteBodyEnd() === '');
$check('settings form has the fields', str_contains($plugin->form(), 'name="widgetCode"') && str_contains($plugin->form(), 'name="placement"'));

$plugin->install();
$_POST = [
    'widgetCode' => '<div data-grades-widget="grid" data-key="k" onclick="x()"></div><script src="https://example.com/evil.js"></script>',
    'placement' => 'pageEnd',
    'label' => 'Reviews',
];
$plugin->post();
$plugin = new pluginGradesReviews();
$widget = '<div class="grades-widget" data-grades-widget="grid" data-key="k"></div>' . $loader;
$check('saved code keeps only the widget settings', $plugin->getValue('widgetCode', false) === '<div data-grades-widget="grid" data-key="k"></div>');
$check('widget after each page', $plugin->pageEnd() === $widget && $plugin->siteSidebar() === '' && $plugin->siteBodyEnd() === '');
$check('form shows the saved code encoded', str_contains($plugin->form(), '&lt;div data-grades-widget=&quot;grid&quot;'));

$_POST = ['placement' => 'siteSidebar'];
$plugin->post();
$plugin = new pluginGradesReviews();
$check('widget in the sidebar', $plugin->pageEnd() === '' && $plugin->siteSidebar()
    === '<div class="plugin plugin-grades-reviews"><h2 class="plugin-label">Reviews</h2><div class="plugin-content">' . $widget . '</div></div>');

$_POST = ['placement' => 'bogus'];
$plugin->post();
$plugin = new pluginGradesReviews();
$check('unknown position falls back', $plugin->getValue('placement') === 'pageEnd');
$check('theme call with settings', str_contains($plugin->widget(['type' => 'list', 'key' => 'abc']), 'data-grades-widget="list" data-key="abc"'));

echo $failures ? "$failures failed" . PHP_EOL : 'All passed' . PHP_EOL;
exit($failures ? 1 : 0);
