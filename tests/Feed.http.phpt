<?php declare(strict_types=1);

/**
 * @phpExtension curl
 */

use Tester\Assert;

require __DIR__ . '/bootstrap.php';


/**
 * Starts a web server over the fixtures and returns its URL.
 */
function startServer(): string
{
	$socket = stream_socket_server('tcp://127.0.0.1:0');
	$address = stream_socket_get_name($socket, remote: false);
	fclose($socket);

	$null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
	$process = proc_open([PHP_BINARY, '-S', $address, '-t', __DIR__ . '/fixtures'], [1 => $null, 2 => $null], $pipes);
	register_shutdown_function(fn() => proc_terminate($process));

	for ($i = 0; $i < 100; $i++) {
		if ($connection = @stream_socket_client("tcp://$address")) { // @ the server may not be running yet
			fclose($connection);
			return "http://$address";
		}
		usleep(50_000);
	}

	Assert::fail('The web server did not start.');
}


$server = startServer();


test('feed is loaded over HTTP', function () use ($server) {
	Assert::same('Test RSS Feed', (string) Feed::load("$server/rss.xml")->title);
	Assert::same('Test RSS Feed', (string) Feed::load('HTTP' . substr("$server/rss.xml", 4))->title);
});


test('redirect to HTTP is followed', function () use ($server) {
	Assert::same('Test RSS Feed', (string) Feed::load("$server/redirect.php?to=/rss.xml")->title);
});


test('redirect to another protocol is not followed', function () use ($server) {
	$target = stream_socket_server('tcp://127.0.0.1:0');
	$url = 'ftp://' . stream_socket_get_name($target, remote: false) . '/rss.xml';

	Assert::exception(
		fn() => Feed::load("$server/redirect.php?to=" . urlencode($url)),
		FeedException::class,
		'Cannot load feed.',
	);
	Assert::false(@stream_socket_accept($target, 0)); // @ no connection is expected
});


test('downloaded feed is stored in cache', function () use ($server) {
	$url = "$server/rss.xml";
	setupCache($url, __DIR__ . '/fixtures/atom.xml');
	Feed::$cacheExpire = -1;

	Assert::same('Test RSS Feed', (string) Feed::load($url)->title);
	Assert::same(file_get_contents(__DIR__ . '/fixtures/rss.xml'), file_get_contents(getCacheFile($url)));
});


test('response that is not a feed is refused and not stored', function () use ($server) {
	Feed::$cacheDir = getTempDir();

	foreach (['invalid.xml', 'maintenance.html'] as $file) {
		foreach ([Feed::load(...), Feed::loadRss(...), Feed::loadAtom(...)] as $load) {
			Assert::exception(fn() => $load("$server/$file"), FeedException::class, 'Invalid feed.');
			Assert::false(is_file(getCacheFile("$server/$file")));
		}
	}

	Assert::exception(fn() => Feed::load("$server/missing.xml"), FeedException::class, 'Cannot load feed.');
});


test('expired cache is kept and used when the response is not a feed', function () use ($server) {
	foreach (['invalid.xml', 'maintenance.html', 'missing.xml'] as $file) {
		$url = "$server/$file";
		setupCache($url, __DIR__ . '/fixtures/rss.xml');
		Feed::$cacheExpire = -1;

		Assert::same('Test RSS Feed', (string) Feed::load($url)->title);
		Assert::same(file_get_contents(__DIR__ . '/fixtures/rss.xml'), file_get_contents(getCacheFile($url)));
	}
});


test('cache that is not a feed is replaced before it expires', function () use ($server) {
	$url = "$server/rss.xml";
	setupCache($url, __DIR__ . '/fixtures/maintenance.html');

	Assert::same('Test RSS Feed', (string) Feed::load($url)->title);
	Assert::same(file_get_contents(__DIR__ . '/fixtures/rss.xml'), file_get_contents(getCacheFile($url)));
});
