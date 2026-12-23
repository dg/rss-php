<?php declare(strict_types=1);

/**
 * RSS for PHP - small and easy-to-use library for consuming an RSS Feed
 */
class Feed
{
	public static string|int $cacheExpire = '1 day';
	public static ?string $cacheDir = null;
	public static string $userAgent = 'FeedFetcher-Google';
	protected SimpleXMLElement $xml;


	/**
	 * Loads RSS or Atom feed.
	 * @throws FeedException
	 */
	public static function load(string $url, ?string $user = null, ?string $pass = null): static
	{
		$xml = self::loadXml($url, $user, $pass);
		return $xml->channel ? self::fromRss($xml) : self::fromAtom($xml);
	}


	/**
	 * Loads RSS feed.
	 * @throws FeedException
	 */
	public static function loadRss(string $url, ?string $user = null, ?string $pass = null): static
	{
		return self::fromRss(self::loadXml($url, $user, $pass));
	}


	/**
	 * Loads Atom feed.
	 * @throws FeedException
	 */
	public static function loadAtom(string $url, ?string $user = null, ?string $pass = null): static
	{
		return self::fromAtom(self::loadXml($url, $user, $pass));
	}


	/**
	 * Parses RSS or Atom feed from a string.
	 * @throws FeedException
	 */
	public static function parse(string $data): static
	{
		$xml = self::parseXml($data) ?? throw new FeedException('Invalid feed.');
		return $xml->channel ? self::fromRss($xml) : self::fromAtom($xml);
	}


	private static function fromRss(SimpleXMLElement $xml): static
	{
		if (!$xml->channel) {
			throw new FeedException('Invalid feed.');
		}

		// RSS 1.0 has items next to the channel
		foreach (iterator_to_array($xml->item, preserve_keys: false) as $item) {
			dom_import_simplexml($xml->channel)->appendChild(dom_import_simplexml($item));
		}

		self::adjustNamespaces($xml);

		foreach ($xml->channel->item as $item) {
			// converts namespaces to dotted tags
			self::adjustNamespaces($item);

			// generate 'url' & 'timestamp' tags
			$item->url = (string) $item->link;
			if (isset($item->{'dc:date'})) {
				$item->timestamp = strtotime((string) $item->{'dc:date'});
			} elseif (isset($item->pubDate)) {
				$item->timestamp = strtotime((string) $item->pubDate);
			}
		}
		$feed = new static;
		$feed->xml = $xml->channel;
		return $feed;
	}


	private static function fromAtom(SimpleXMLElement $xml): static
	{
		if (!self::isAtom($xml)) {
			throw new FeedException('Invalid feed.');
		}

		// generate 'url' & 'timestamp' tags
		foreach ($xml->entry as $entry) {
			$entry->url = (string) $entry->link['href'];
			$entry->timestamp = strtotime((string) $entry->updated);
		}
		$feed = new static;
		$feed->xml = $xml;
		return $feed;
	}


	/**
	 * Returns property value. Do not call directly.
	 */
	public function __get(string $name): mixed
	{
		return $this->xml->{$name};
	}


	/**
	 * Sets value of a property. Do not call directly.
	 */
	public function __set(string $name, mixed $value): void
	{
		throw new Exception("Cannot assign to a read-only property '$name'.");
	}


	/**
	 * Converts a SimpleXMLElement into an array.
	 */
	public function toArray(?SimpleXMLElement $xml = null): string|array
	{
		if ($xml === null) {
			$xml = $this->xml;
		}

		if (!$xml->children()) {
			return (string) $xml;
		}

		$arr = [];
		foreach ($xml->children() as $tag => $child) {
			if (count($xml->$tag) === 1) {
				$arr[$tag] = $this->toArray($child);
			} else {
				$arr[$tag][] = $this->toArray($child);
			}
		}

		return $arr;
	}


	/**
	 * Load XML from cache or HTTP.
	 * @throws FeedException
	 */
	private static function loadXml(string $url, ?string $user, ?string $pass): SimpleXMLElement
	{
		if (!preg_match('~^https?://~i', $url)) {
			throw new FeedException('Feed URL must start with http:// or https://.');
		}

		$e = self::$cacheExpire;
		$cacheFile = self::$cacheDir . '/feed.' . md5(serialize(func_get_args())) . '.xml';
		$cached = self::$cacheDir
			? self::parseXml((string) @file_get_contents($cacheFile)) // @ the cache may not exist
			: null;

		if ($cached !== null && time() - filemtime($cacheFile) <= (is_string($e) ? strtotime($e) - time() : $e)) {
			return $cached;
		}

		$data = self::httpRequest($url, $user, $pass);
		$xml = self::parseXml((string) $data);
		if ($xml === null) {
			return $cached ?? throw new FeedException($data ? 'Invalid feed.' : 'Cannot load feed.');
		}

		if (self::$cacheDir) {
			file_put_contents($cacheFile, $data);
		}

		return $xml;
	}


	/**
	 * Process HTTP request.
	 */
	private static function httpRequest(string $url, ?string $user, ?string $pass): string|false
	{
		if (extension_loaded('curl')) {
			$curl = curl_init();
			curl_setopt($curl, CURLOPT_URL, $url);
			if ($user !== null || $pass !== null) {
				curl_setopt($curl, CURLOPT_USERPWD, "$user:$pass");
			}
			curl_setopt($curl, CURLOPT_USERAGENT, self::$userAgent); // some feeds require a user agent
			curl_setopt($curl, CURLOPT_HEADER, value: false);
			curl_setopt($curl, CURLOPT_TIMEOUT, 20);
			curl_setopt($curl, CURLOPT_ENCODING, '');
			curl_setopt($curl, CURLOPT_RETURNTRANSFER, value: true); // no echo, just return result
			if (!ini_get('open_basedir')) {
				curl_setopt($curl, CURLOPT_FOLLOWLOCATION, value: true); // sometime is useful :)
				curl_setopt($curl, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
			}
			$result = curl_exec($curl);
			return curl_errno($curl) === 0 && curl_getinfo($curl, CURLINFO_HTTP_CODE) === 200 && is_string($result)
				? $result
				: false;

		} else {
			$context = null;
			if ($user !== null && $pass !== null) {
				$options = [
					'http' => [
						'method' => 'GET',
						'header' => 'Authorization: Basic ' . base64_encode($user . ':' . $pass) . "\r\n",
					],
				];
				$context = stream_context_create($options);
			}

			return file_get_contents($url, false, $context);
		}
	}


	/**
	 * Parses XML, returns null when it is not a feed.
	 */
	private static function parseXml(string $data): ?SimpleXMLElement
	{
		$xml = simplexml_load_string(trim($data), options: LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_NOCDATA);
		return $xml !== false && ($xml->channel || self::isAtom($xml)) ? $xml : null;
	}


	private static function isAtom(SimpleXMLElement $xml): bool
	{
		$ns = $xml->getDocNamespaces() ?: [];
		return in_array('http://www.w3.org/2005/Atom', $ns, true)
			|| in_array('http://purl.org/atom/ns#', $ns, true);
	}


	/**
	 * Generates better accessible namespaced tags.
	 */
	private static function adjustNamespaces(SimpleXMLElement $el): void
	{
		foreach ($el->getNamespaces(true) as $prefix => $ns) {
			if ($prefix === '') {
				continue;
			}
			$children = $el->children($ns);
			foreach ($children as $tag => $content) {
				$el->{$prefix . ':' . $tag} = $content;
			}
		}
	}
}


/**
 * An exception generated by Feed.
 */
class FeedException extends Exception
{
}
