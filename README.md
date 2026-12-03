# Laravel PHP URL Shortener

A small URL shortener with click stats, built with **Laravel (PHP)**, Inertia and React.

It is one of three identical apps used to compare Laravel's flavors:

- [laravel-php-url-shortener](https://github.com/mertbag96/laravel-php-url-shortener) (this repo)
- [laravel-rust-url-shortener](https://github.com/mertbag96/laravel-rust-url-shortener)
- [laravel-go-url-shortener](https://github.com/mertbag96/laravel-go-url-shortener)

All three follow the same [SPEC.md](SPEC.md): routes, validation, database schema
and Inertia props. The React pages are shared unchanged between them.

## Benchmark

The three apps are load-tested against each other in [laravel-url-shortener-benchmark](https://github.com/mertbag96/laravel-url-shortener-benchmark): 7 server setups, 7 endpoints, a concurrency sweep and 3 repeats of every run.

On the redirect endpoint at 50 connections, this app handled about 730 requests per second on PHP-FPM and 3,900 on Laravel Octane with FrankenPHP. Rust handled about 11,900 and Go about 10,200. See the [interactive results page](https://claude.ai/artifact/B6Em3W2h2mYwP66ZP3J5gC) for charts, and that repo for the full results and how they were measured.

## Features

- Shorten a URL with a custom or random slug
- Edit and delete links
- `/{slug}` redirects and records each click (referrer host and user agent)
- Per-link stats: total clicks, clicks per day for the last 7 days, top referrers

## Stack

Laravel 13 · PHP 8.5 · Inertia 3 · React 19 · TypeScript · Tailwind CSS 4 · SQLite · Pest

## Setup

```bash
composer setup
php artisan db:seed   # optional: 15 sample links with clicks
composer dev
```

With [Laravel Herd](https://herd.laravel.com), the app is served at
`http://laravel-php-url-shortener.test` once the folder is inside your Herd path.

## Checks

```bash
composer ci:check   # lint, formatting, types, PHPStan and tests
```
