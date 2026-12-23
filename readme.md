RSS & Atom Feeds for PHP
========================

[![Downloads this Month](https://img.shields.io/packagist/dm/dg/rss-php.svg)](https://packagist.org/packages/dg/rss-php)
[![Latest Stable Version](https://poser.pugx.org/dg/rss-php/v/stable)](https://github.com/dg/rss-php/releases)
[![License](https://img.shields.io/badge/license-New%20BSD-blue.svg)](https://github.com/dg/rss-php/blob/master/license.md)

RSS & Atom Feeds for PHP is a very small and easy-to-use library for consuming an RSS and Atom feeds.

It requires PHP 8.2 or newer with CURL extension or enabled allow_url_fopen
and is licensed under the New BSD License. You can obtain the latest version from
our [GitHub repository](https://github.com/dg/rss-php/releases) or install it via Composer:

```
composer require dg/rss-php
```

Supported Versions
------------------

Version **1.8** is supported. Versions 1.7 and older have reached their end of support
and receive no further fixes.


[Support Me](https://github.com/sponsors/dg)
--------------------------------------------

Do you like RSS? Are you looking forward to the new features?

[![Buy me a coffee](https://files.nette.org/icons/donation-3.svg)](https://github.com/sponsors/dg)

Thank you!


Usage
-----

Download RSS feed from URL:

```php
$rss = Feed::loadRss($url);
```

The returned properties are SimpleXMLElement objects. Extracting
the information from the channel is easy:

```php
echo 'Title: ', $rss->title;
echo 'Description: ', $rss->description;
echo 'Link: ', $rss->link;

foreach ($rss->item as $item) {
	echo 'Title: ', $item->title;
	echo 'Link: ', $item->url;
	echo 'Timestamp: ', $item->timestamp;
	echo 'Description ', $item->description;
	echo 'HTML encoded content: ', $item->{'content:encoded'};
}
```

Download Atom feed from URL:

```php
$atom = Feed::loadAtom($url);
```

Only `http://` and `https://` URLs are loaded. If you need to download the feed in your own way,
for example with a cookie or using an HTTP client, or to read it from a file, pass its content to `parse()`:

```php
$feed = Feed::parse(file_get_contents('feed.xml'));
```

You can also enable caching. The directory should not be accessible from the web:

```php
Feed::$cacheDir = __DIR__ . '/../temp';
Feed::$cacheExpire = '5 hours';
```

You can setup a User-Agent if needed:

```php
Feed::$userAgent = "FeedFetcher-Google; (+http://www.google.com/feedfetcher.html)";
```


Feed URLs from Users
--------------------

The library loads any `http://` or `https://` URL, including one that leads to your internal network.
If users of your application can enter feed URLs, check first where they lead, or download the feeds
yourself and use `Feed::parse()`.


If you like it, **[please make a donation now](https://nette.org/make-donation?to=rss-php)**. Thank you!
