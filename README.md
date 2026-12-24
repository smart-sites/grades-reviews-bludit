# Grades.com Reviews for Bludit

Show your Google reviews and reviews from other sites on your Bludit site with a Grades.com review widget: after each
page, in the sidebar, or wherever your theme puts it. Reviews update on their own, so new reviews appear without
editing your pages.

![Grades.com review carousel widget: Google review cards with star ratings and a 4.1 average from 260 reviews](https://raw.githubusercontent.com/smart-sites/grades-reviews-bludit/main/assets/screenshot.png)

## Layouts

Choose the design in Grades.com; the plugin shows whichever one you pick:

- Rating badge
- Review button
- Carousel
- Grid
- List with replies
- Spotlight quote
- Floating badge

See them all at [grades.com/widgets](https://www.grades.com/widgets).

## Requirements

- Bludit 3.13 or newer
- A Grades.com plan with Review Widgets (Starter and up)

## Installation

1. Download the latest release and unzip it into `bl-plugins/grades-reviews`.
2. In the Bludit admin, go to Plugins and activate "Grades.com Reviews".

## Setup

1. In Grades.com, open [Review Widgets](https://my.grades.com/review-widgets), choose a design and copy its code.
2. In the plugin settings, paste the code into "Widget code".
3. Choose where to show the widget and save:
   - after the content of each page
   - in the sidebar (with a title of your choice)
   - at the end of every page, for the floating badge
   - only where your theme calls it

Only the widget settings are saved from the pasted code.

## In a theme

```php
<?php echo gradesWidget(); ?>
<?php echo gradesWidget(['type' => 'carousel', 'key' => 'YOUR_WIDGET_KEY']); ?>
```

With no argument it shows the widget from the plugin settings. `type` is the layout (`data-grades-widget` in the code)
and `key` is the widget key (`data-key`).

## Tests

```
php tests/WidgetCodeTest.php
BLUDIT_ROOT=/path/to/bludit php tests/PluginTest.php
```

`PluginTest.php` runs the plugin on the Bludit plugin base class: settings form, saving and every placement.

## Privacy and security

Only the widget's settings (the `data-*` attributes of the widget element) are used from pasted code. Scripts, styles
and any other markup in the pasted code are never printed, and every value is escaped.

The page loads the Grades.com loader (`https://app.grades.com/embed/widget.js`), and the visitor's browser loads the
widget from app.grades.com. The loader sets no cookies.

No API key is needed. The key in the widget code is a publishable key that only reads public reviews.

## Support

- Integrations: [grades.com/integrations](https://www.grades.com/integrations)
- Help: support@grades.com
- Bugs: [GitHub issues](https://github.com/smart-sites/grades-reviews-bludit/issues)

## License

MIT; see `LICENSE`. The widget loaded from app.grades.com is part of the Grades.com service and is covered by the
[Grades.com Terms](https://www.grades.com/terms), not by this license.
