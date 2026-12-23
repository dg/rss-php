<?php declare(strict_types=1);

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


test('RSS 1.0 with items next to the channel', function () {
	setupCache('http://example.com/rss1', __DIR__ . '/fixtures/rss1.xml');
	$feed = Feed::loadRss('http://example.com/rss1');

	Assert::same('Test RSS 1.0 Feed', (string) $feed->title);
	Assert::count(2, $feed->item);

	$item = $feed->item[0];
	Assert::same('First Article', (string) $item->title);
	Assert::same('https://example.com/1', (string) $item->url);
	Assert::same(strtotime('2024-01-15T10:30:00+00:00'), (int) $item->timestamp);
	Assert::same('Test Author', (string) $item->{'dc:creator'});

	Assert::same('Second Article', (string) $feed->item[1]->title);
});


test('RSS 1.0 is detected and converted to array', function () {
	setupCache('http://example.com/rss1', __DIR__ . '/fixtures/rss1.xml');
	$arr = Feed::load('http://example.com/rss1')->toArray();

	Assert::same(['First Article', 'Second Article'], array_column($arr['item'], 'title'));
});
