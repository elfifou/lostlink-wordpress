![Lostlink](.wordpress-org/banner-1544x500.png)

# Lostlink – 404 Monitor & Smart Redirects

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/lostlink?label=WordPress.org)](https://wordpress.org/plugins/lostlink/)
[![Active installs](https://img.shields.io/wordpress/plugin/installs/lostlink)](https://wordpress.org/plugins/lostlink/advanced/)
[![Rating](https://img.shields.io/wordpress/plugin/rating/lostlink)](https://wordpress.org/support/plugin/lostlink/reviews/)
[![CI](https://github.com/elfifou/lostlink-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/elfifou/lostlink-wordpress/actions/workflows/ci.yml)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![WordPress 6.5+](https://img.shields.io/badge/WordPress-6.5%2B-21759b)
![PHPStan max](https://img.shields.io/badge/PHPStan-level%20max%20%2B%20strict-brightgreen)
![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

A WordPress plugin that finds the broken URLs that cost you visitors, ranks them by priority and fixes them with the right 301 redirect in one click.

- Records every 404 served by WordPress, per URL, with its referers and a 14-day history.
- Ranks the broken URLs by priority (Critical, High, Medium, Low) on a dashboard in Tools > Lostlink.
- Suggests the closest published content as the redirect target, and creates the redirect in the Redirection plugin or in its own built-in redirects.
- Supports Polylang, WP-CLI, and imports the 404 log of Redirection.

**Install it from WordPress.org: [wordpress.org/plugins/lostlink](https://wordpress.org/plugins/lostlink/)** (or search for "Lostlink" in Plugins > Add New Plugin).

The full description, FAQ and changelog are in [readme.txt](readme.txt), the WordPress.org readme.

![The dashboard](.wordpress-org/screenshot-1.png)

## Requirements

- WordPress 6.5 or later
- PHP 8.1 or later

## Development

The development tools are installed with `composer install`. On every push, [GitHub Actions](.github/workflows/ci.yml) runs:

- [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) and PHPCompatibility, see `phpcs.xml.dist`;
- [PHPStan](https://phpstan.org/) at level max with the strict rules and the WordPress extension, without baseline, see `phpstan.neon.dist`;
- PHPUnit on the WordPress test suite, see `phpunit.xml.dist` and `tests/`, on PHP 8.1 and 8.4, WordPress 6.5 and latest;
- [Plugin Check](https://wordpress.org/plugins/plugin-check/), on the release archive.

The release archive is built with [`wp dist-archive`](https://github.com/wp-cli/dist-archive-command), which leaves out the files listed in `.distignore`:

```
wp dist-archive . --plugin-dirname=lostlink
```

The WordPress.org assets (icon, banners, screenshots) are in `.wordpress-org/`.

## Releasing

1. Set the new version in `lostlink.php` (the `Version:` header and `LOSTLINK_VERSION`) and in the `Stable tag:` of `readme.txt`, and add its entry to the changelog of `readme.txt`.
2. Commit, then tag and push: `git tag v1.2.3 && git push origin main v1.2.3`.

The [Deploy](.github/workflows/deploy.yml) workflow then runs the checks, makes sure the tag matches these versions, publishes the release and the `.wordpress-org/` assets to the WordPress.org SVN, and attaches the zip to a GitHub release.

A change to `readme.txt` or `.wordpress-org/` alone (FAQ, "Tested up to", screenshots) needs no new version: once pushed to `main`, the [Readme and assets](.github/workflows/readme.yml) workflow publishes it to the SVN trunk and to the tag of the current `Stable tag`. It refuses when `main` has unreleased code changes: the readme then goes out with the next release.

## Contributing

Bugs and feature requests are welcome in the [issues](https://github.com/elfifou/lostlink-wordpress/issues). For help, use the [WordPress.org support forum](https://wordpress.org/support/plugin/lostlink/). Security issues are reported privately, see [SECURITY.md](SECURITY.md).

## License

[GPL-2.0-or-later](LICENSE).
