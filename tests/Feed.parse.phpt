<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('RSS feed', function () {
	$feed = Feed::parse(file_get_contents(__DIR__ . '/fixtures/rss.xml'));

	Assert::same('Test RSS Feed', (string) $feed->title);
	Assert::count(2, $feed->item);
	Assert::same((string) $feed->item[0]->link, (string) $feed->item[0]->url);
});


test('Atom feed', function () {
	$feed = Feed::parse(file_get_contents(__DIR__ . '/fixtures/atom.xml'));

	Assert::same('Test Atom Feed', (string) $feed->title);
	Assert::same((string) $feed->entry[0]->link['href'], (string) $feed->entry[0]->url);
});


test('whitespace around the document is ignored', function () {
	$feed = Feed::parse("\r\n\t" . file_get_contents(__DIR__ . '/fixtures/rss.xml') . "\n\n");

	Assert::same('Test RSS Feed', (string) $feed->title);
});


test('data that is not a feed', function () {
	$invalid = [
		'',
		'not XML',
		'<rss><channel><title>A & B</title></channel></rss>',
		'<rss><channel><title>unfinished</title>',
		'<rss/>',
		file_get_contents(__DIR__ . '/fixtures/invalid.xml'),
	];

	foreach ($invalid as $data) {
		Assert::exception(fn() => Feed::parse($data), FeedException::class, 'Invalid feed.');
	}
});


test('external entities are not loaded', function () {
	$file = getTempDir() . '/secret.txt';
	file_put_contents($file, 'secret');
	$url = 'file:///' . ltrim(strtr($file, '\\', '/'), '/');
	$feed = Feed::parse(<<<XML
		<!DOCTYPE rss [<!ENTITY file SYSTEM "$url">]>
		<rss><channel><title>[&file;]</title></channel></rss>
		XML);

	Assert::same('[]', (string) $feed->title);
});
