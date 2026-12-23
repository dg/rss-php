<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('loadRss throws on Atom feed', function () {
	setupCache('http://example.com/atom', __DIR__ . '/fixtures/atom.xml');

	Assert::exception(
		fn() => Feed::loadRss('http://example.com/atom'),
		FeedException::class,
		'Invalid feed.',
	);
});


test('loadAtom throws on RSS feed', function () {
	setupCache('http://example.com/rss', __DIR__ . '/fixtures/rss.xml');

	Assert::exception(
		fn() => Feed::loadAtom('http://example.com/rss'),
		FeedException::class,
		'Invalid feed.',
	);
});


test('loadAtom throws on invalid XML', function () {
	setupCache('http://example.com/invalid', __DIR__ . '/fixtures/invalid.xml');

	Assert::exception(
		fn() => Feed::loadAtom('http://example.com/invalid'),
		FeedException::class,
		'Invalid feed.',
	);
});


test('only HTTP and HTTPS URLs are loaded', function () {
	$file = __DIR__ . '/fixtures/rss.xml';
	$urls = [
		$file,
		'file://' . $file,
		'php://filter/resource=' . $file,
		'data:text/xml,<rss/>',
		'ftp://example.com/rss',
		'gopher://example.com/_rss',
		'dict://example.com/rss',
		' http://example.com/rss',
		"file://$file#\nhttp://example.com/rss",
		'',
	];

	foreach ($urls as $url) {
		setupCache($url, $file);
		foreach ([Feed::load(...), Feed::loadRss(...), Feed::loadAtom(...)] as $load) {
			Assert::exception(
				fn() => $load($url),
				FeedException::class,
				'Feed URL must start with http:// or https://.',
			);
		}
	}
});


test('__set throws exception', function () {
	setupCache('http://example.com/rss', __DIR__ . '/fixtures/rss.xml');
	$feed = Feed::loadRss('http://example.com/rss');

	Assert::exception(
		fn() => $feed->foo = 'bar',
		Exception::class,
		"Cannot assign to a read-only property 'foo'.",
	);
});
