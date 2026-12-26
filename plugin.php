<?php

/**
 * Grades.com Reviews for Bludit.
 *
 * @copyright  Copyright (C) 2026 Grades.com
 * @license    MIT License; see LICENSE
 */

use GradesCom\GradesReviewsBludit\WidgetCode;

class pluginGradesReviews extends Plugin
{
    /** Where the default widget can be shown: hook name => label. */
    private const POSITIONS = [
        'pageEnd' => 'After the content of each page',
        'siteSidebar' => 'In the sidebar',
        'siteBodyEnd' => 'At the end of every page (for the floating badge)',
        'none' => 'Only where my theme calls gradesWidget()',
    ];

    /**
     * Loaded on first use, never when Bludit reads this file: Bludit treats every class
     * declared while it loads plugin.php files as a plugin of its own.
     */
    private static function loadWidgetCode()
    {
        require_once __DIR__ . '/WidgetCode.php';
    }

    public function init()
    {
        $this->dbFields = [
            'widgetCode' => '',
            // Bludit keeps its own "position" value for the order of plugins, so this one has another name.
            'placement' => 'pageEnd',
            'label' => 'Reviews',
        ];
    }

    /**
     * Scripts and other markup are dropped before the settings are saved.
     */
    public function post()
    {
        self::loadWidgetCode();

        if (isset($_POST['widgetCode'])) {
            $_POST['widgetCode'] = WidgetCode::filter($_POST['widgetCode']);
        }

        if (isset($_POST['placement']) && !isset(self::POSITIONS[$_POST['placement']])) {
            $_POST['placement'] = 'pageEnd';
        }

        return parent::post();
    }

    public function form()
    {
        $html = '<div class="alert alert-primary" role="alert">' . $this->description() . '</div>';

        $html .= '<div>';
        $html .= '<label>Widget code</label>';
        $html .= '<textarea name="widgetCode" rows="5" placeholder="&lt;div data-grades-widget=&quot;carousel&quot; data-key=&quot;...&quot;&gt;&lt;/div&gt;">'
            . $this->getValue('widgetCode') . '</textarea>';
        $html .= '<span class="tip">In Grades.com, open Review Widgets (https://my.grades.com/review-widgets), choose a design'
            . ' and copy its code here. Only the widget settings are saved, never scripts.</span>';
        $html .= '</div>';

        $html .= '<div>';
        $html .= '<label>Where to show the widget</label>';
        $html .= '<select name="placement">';

        foreach (self::POSITIONS as $value => $label) {
            $selected = $this->getValue('placement') === $value ? ' selected' : '';
            $html .= '<option value="' . $value . '"' . $selected . '>' . $label . '</option>';
        }

        $html .= '</select>';
        $html .= '</div>';

        $html .= '<div>';
        $html .= '<label>Sidebar title</label>';
        $html .= '<input name="label" type="text" value="' . $this->getValue('label') . '">';
        $html .= '<span class="tip">Shown above the widget when it is in the sidebar.</span>';
        $html .= '</div>';

        return $html;
    }

    /**
     * The widget embed: the default widget from the settings, or one from the given embed code or settings map.
     *
     * @param mixed $input
     */
    public function widget($input = null)
    {
        self::loadWidgetCode();

        $settings = ($input === null || $input === '' || $input === [])
            ? WidgetCode::parse((string) $this->getValue('widgetCode', false))
            : WidgetCode::settings($input);

        return WidgetCode::embed($settings);
    }

    public function pageEnd()
    {
        return $this->getValue('placement') === 'pageEnd' ? $this->widget() : '';
    }

    public function siteBodyEnd()
    {
        return $this->getValue('placement') === 'siteBodyEnd' ? $this->widget() : '';
    }

    public function siteSidebar()
    {
        if ($this->getValue('placement') !== 'siteSidebar') {
            return '';
        }

        $widget = $this->widget();

        if ($widget === '') {
            return '';
        }

        $html = '<div class="plugin plugin-grades-reviews">';

        if ($this->getValue('label') !== '') {
            $html .= '<h2 class="plugin-label">' . $this->getValue('label') . '</h2>';
        }

        return $html . '<div class="plugin-content">' . $widget . '</div></div>';
    }
}

if (!function_exists('gradesWidget')) {
    /**
     * For themes: <?php echo gradesWidget(); ?> or <?php echo gradesWidget(['type' => 'carousel', 'key' => '...']); ?>
     *
     * @param mixed $input
     */
    function gradesWidget($input = null)
    {
        $plugin = function_exists('getPlugin') ? getPlugin('pluginGradesReviews') : false;

        return $plugin ? $plugin->widget($input) : '';
    }
}
