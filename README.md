# DoRoutes Booking (WordPress plugin)

The `[doroutes_booking]` shortcode and its settings page. The booking form itself is the `<doroutes-booking>` element served by DoRoutes (`doroutes-ui`). `readme.txt` is the WordPress.org readme.

## Development

PHP 8.1+ with Composer:

```sh
composer install
composer lint   # PHPCS, WordPress standards
composer test   # PHPUnit with Brain Monkey
```

Point a local WordPress at a local API with `define( 'DOROUTES_BOOKING_API', 'http://127.0.0.1:8080' );` in `wp-config.php`.

## Releasing

1. Raise `Version` in `doroutes-booking.php` and `Stable tag` in `readme.txt` together (CI checks they match), and add the version to the readme's changelog.
2. Merge `development` into `main`. The `release` workflow tags `v<version>` and attaches `doroutes-booking-<version>.zip` to the GitHub release. A version already released is skipped.
3. WordPress.org: upload the zip's files to the plugin's SVN `trunk`, copy them to `tags/<version>`, and put `.wordpress-org/*` (icon and banner) in SVN `assets/`.

Copyright rm-rf software ltd. GPLv2 or later (`LICENSE`).
