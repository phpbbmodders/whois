<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbbmodders\whois\service;

use phpbb\cache\driver\driver_interface as cache_driver;
use phpbb\config\config;

/**
 * Whois, location, hostname and Tor/VPN lookups for IP addresses.
 *
 * The Whois record comes from the regional registry that owns the address:
 * IANA is asked first, and its answer names that registry's Whois server.
 * The location comes from ip-api.com, Tor exits from the Tor Project's
 * official exit list, and VPN/proxy/datacenter flags (optional, needs an API
 * key) from ipapi.is.
 *
 * Successful answers are kept in phpBB's cache for the number of minutes set
 * in the ACP, so they expire on their own and are removed by "Purge cache".
 */
class lookup
{
	/** Whois servers this extension will connect to; referrals elsewhere are ignored */
	const ALLOWED_SERVERS = [
		'whois.iana.org',
		'whois.arin.net',
		'whois.ripe.net',
		'whois.apnic.net',
		'whois.lacnic.net',
		'whois.afrinic.net',
	];

	/** Seconds to wait for a connection or for more data */
	const TIMEOUT = 10;

	/** Largest Whois response kept, in bytes */
	const MAX_RESPONSE = 262144;

	/** Location service; its free tier is HTTP only */
	const GEO_URL = 'http://ip-api.com/json/%s?fields=status,country,countryCode,regionName,city,zip,lat,lon,as';

	/** The Tor Project's list of current exit node addresses, one per line */
	const TOR_LIST_URL = 'https://check.torproject.org/torbulkexitlist';

	/** VPN/proxy/datacenter detection; the flags need an API key */
	const SECURITY_URL = 'https://api.ipapi.is/?q=%s';

	/** Prefix for this extension's cache entries */
	const CACHE_PREFIX = '_whois_lookup_';

	/** @var cache_driver */
	protected $cache;

	/** @var config */
	protected $config;

	/**
	 * Constructor
	 *
	 * @param cache_driver $cache  phpBB cache, holds recent answers
	 * @param config       $config Board configuration (cache times, ipapi.is settings)
	 */
	public function __construct(cache_driver $cache, config $config)
	{
		$this->cache = $cache;
		$this->config = $config;
	}

	/**
	 * Look up the Whois record for an IP address.
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return array{server: string, response: string, error: string}
	 *               server: host that was asked; response: its answer as
	 *               UTF-8 text ('' on failure); error: why it failed ('' on success)
	 */
	public function whois(string $ip): array
	{
		if (!filter_var($ip, FILTER_VALIDATE_IP))
		{
			return ['server' => '', 'response' => '', 'error' => 'invalid IP address'];
		}

		$cached = $this->cache_get('whois', $ip);
		if (is_array($cached))
		{
			return $cached;
		}

		$server = $this->find_registry($ip);

		// ARIN returns only a short list of networks unless asked for full
		// details with "n + <ip>"
		$query = ($server === 'whois.arin.net') ? 'n + ' . $ip : $ip;

		$error = '';
		$response = $this->query($server, $query, $error);
		$result = ['server' => $server, 'response' => $response, 'error' => $error];

		if ($error === '' && $response !== '')
		{
			$this->cache_put('whois', $ip, $result);
		}

		return $result;
	}

	/**
	 * Pick the key facts out of a Whois record.
	 *
	 * ARIN lists the widest network first and the most specific last, so its
	 * last match is used; the other registries put the specific network first.
	 *
	 * @param string $record Whois record text
	 * @param string $server Whois server that sent it
	 * @return array asn, network, organization, abuse; '' when not found
	 */
	public function summary(string $record, string $server): array
	{
		$last = ($server === 'whois.arin.net');

		$asn = $this->field($record, ['originas', 'origin', 'aut-num'], $last);
		if ($asn !== '' && preg_match('/^(?:AS)?(\d+)/i', $asn, $match))
		{
			$asn = 'AS' . $match[1];
		}

		return [
			'asn'			=> $asn,
			'network'		=> $this->field($record, ['cidr', 'inetnum', 'inet6num', 'netrange', 'route', 'route6'], $last),
			'organization'	=> $this->field($record, ['orgname', 'org-name', 'owner', 'organisation', 'descr', 'netname'], $last),
			'abuse'			=> $this->field($record, ['orgabuseemail', 'abuse-mailbox', 'e-mail'], $last),
		];
	}

	/**
	 * Look up where an IP address is.
	 *
	 * Private and reserved addresses are not looked up.
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return array|null country, country_code (two lowercase letters or ''),
	 *                    region, city, postal, lat, lon, asn ("AS15169" or '');
	 *                    null if unknown
	 */
	public function location(string $ip): array|null
	{
		if (!$this->is_public($ip))
		{
			return null;
		}

		$cached = $this->cache_get('geo', $ip);
		if (is_array($cached))
		{
			return $cached;
		}

		$data = json_decode((string) $this->http_get(sprintf(self::GEO_URL, rawurlencode($ip))), true);
		if (!is_array($data) || ($data['status'] ?? '') !== 'success')
		{
			return null;
		}

		$country_code = strtolower((string) ($data['countryCode'] ?? ''));
		$location = [
			'country'		=> (string) ($data['country'] ?? ''),
			'country_code'	=> preg_match('/^[a-z]{2}$/', $country_code) ? $country_code : '',
			'region'		=> (string) ($data['regionName'] ?? ''),
			'city'			=> (string) ($data['city'] ?? ''),
			'postal'		=> (string) ($data['zip'] ?? ''),
			'lat'			=> (float) ($data['lat'] ?? 0),
			'lon'			=> (float) ($data['lon'] ?? 0),
			// "AS15169 Google LLC"; used when the Whois record has no ASN
			'asn'			=> preg_match('/^AS(\d+)\b/', (string) ($data['as'] ?? ''), $match) ? 'AS' . $match[1] : '',
		];

		$this->cache_put('geo', $ip, $location);

		return $location;
	}

	/**
	 * Look up the host name of an IP address (reverse DNS).
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return string Host name, or '' if it has none
	 */
	public function hostname(string $ip): string
	{
		if (!filter_var($ip, FILTER_VALIDATE_IP))
		{
			return '';
		}

		$cached = $this->cache_get('host', $ip);
		if (is_string($cached))
		{
			return $cached;
		}

		$host = @gethostbyaddr($ip);
		$host = (is_string($host) && $host !== $ip) ? $host : '';

		$this->cache_put('host', $ip, $host);

		return $host;
	}

	/**
	 * Check an IP address against the Tor Project's exit node list.
	 *
	 * The list is downloaded at most once per "Tor list cache time".
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return bool|null True if it is a Tor exit, false if not, null if the
	 *                   list could not be downloaded
	 */
	public function is_tor_exit(string $ip): bool|null
	{
		$list = $this->cache->get(self::CACHE_PREFIX . 'tor_list');

		if (!is_array($list))
		{
			$body = $this->http_get(self::TOR_LIST_URL);
			if ($body === null)
			{
				return null;
			}

			$list = [];
			foreach (preg_split('/\R/', $body) as $line)
			{
				$line = trim($line);
				if (filter_var($line, FILTER_VALIDATE_IP))
				{
					$list[$line] = true;
				}
			}

			// An empty list means the download went wrong, not that Tor has no exits
			if (!$list)
			{
				return null;
			}

			$this->cache->put(self::CACHE_PREFIX . 'tor_list', $list, max(1, (int) $this->config['whois_lookup_tor_ttl']) * 60);
		}

		return isset($list[$ip]);
	}

	/**
	 * Get VPN, proxy and datacenter flags from ipapi.is.
	 *
	 * Only runs when the ACP setting is on and an API key is set: since
	 * September 2026 ipapi.is only sends these flags to requests with a key.
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return array|null vpn, proxy, datacenter (bools), company_type; null
	 *                    when off, for private addresses, or on failure
	 */
	public function security(string $ip): array|null
	{
		$key = (string) $this->config['whois_lookup_ipapi_key'];
		if (!$this->config['whois_lookup_security'] || $key === '' || !$this->is_public($ip))
		{
			return null;
		}

		$cached = $this->cache_get('security', $ip);
		if (is_array($cached))
		{
			return $cached;
		}

		// The key goes in a header so it stays out of URLs and server logs
		$data = json_decode((string) $this->http_get(sprintf(self::SECURITY_URL, rawurlencode($ip)), ['Authorization: Bearer ' . $key]), true);
		if (!is_array($data) || !empty($data['error']) || !array_key_exists('is_vpn', $data))
		{
			return null;
		}

		$security = [
			'vpn'			=> !empty($data['is_vpn']),
			'proxy'			=> !empty($data['is_proxy']),
			'datacenter'	=> !empty($data['is_datacenter']),
			'company_type'	=> is_array($data['company'] ?? null) ? (string) ($data['company']['type'] ?? '') : '',
		];

		$this->cache_put('security', $ip, $security);

		return $security;
	}

	/**
	 * Ask IANA which regional registry owns an address.
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return string Whois server; whois.iana.org if IANA names no allowed server
	 */
	protected function find_registry(string $ip): string
	{
		$error = '';
		$response = $this->query('whois.iana.org', $ip, $error);

		// IPv4 answers carry "refer:", IPv6 answers carry "whois:"
		if ($response !== '' && preg_match('/^(?:refer|whois):\s*(\S+)/mi', $response, $match))
		{
			$referral = strtolower($match[1]);
			if (in_array($referral, self::ALLOWED_SERVERS, true))
			{
				return $referral;
			}
		}

		return 'whois.iana.org';
	}

	/**
	 * Send one query to a Whois server on port 43.
	 *
	 * @param string $server Whois server host, one of ALLOWED_SERVERS
	 * @param string $query  Text to send
	 * @param string $error  Set to the reason when the query fails
	 * @return string The answer as UTF-8 text, or '' on failure
	 */
	protected function query(string $server, string $query, string &$error): string
	{
		if (!in_array($server, self::ALLOWED_SERVERS, true))
		{
			$error = 'server not allowed';
			return '';
		}

		$errno = 0;
		$errstr = '';
		$socket = @fsockopen($server, 43, $errno, $errstr, self::TIMEOUT);
		if (!$socket)
		{
			$error = $errno . ' - ' . $errstr;
			return '';
		}

		stream_set_timeout($socket, self::TIMEOUT);

		// CRLF as per RFC 3912
		fwrite($socket, $query . "\r\n");

		$response = '';
		while (!feof($socket) && strlen($response) < self::MAX_RESPONSE)
		{
			$chunk = fread($socket, 8192);
			if ($chunk === false || stream_get_meta_data($socket)['timed_out'])
			{
				break;
			}
			$response .= $chunk;
		}
		fclose($socket);

		// Some registries (LACNIC) answer in Latin-1
		if (!mb_check_encoding($response, 'UTF-8'))
		{
			$response = mb_convert_encoding($response, 'UTF-8', 'ISO-8859-1');
		}

		return $response;
	}

	/**
	 * Fetch a URL over HTTP(S).
	 *
	 * @param string $url     Address to fetch
	 * @param array  $headers Extra request headers
	 * @return string|null Response body, or null on failure or a non-2xx status
	 */
	protected function http_get(string $url, array $headers = []): string|null
	{
		$context = stream_context_create(['http' => [
			'timeout'		=> self::TIMEOUT,
			'ignore_errors'	=> true,
			'header'		=> array_merge(['User-Agent: phpBB Whois Lookup extension'], $headers),
		]]);

		$body = @file_get_contents($url, false, $context);

		// $http_response_header is filled in by file_get_contents
		$status = (isset($http_response_header[0]) && preg_match('#^HTTP/\S+\s+(\d{3})#', $http_response_header[0], $match)) ? (int) $match[1] : 0;

		return ($body !== false && $status >= 200 && $status < 300) ? $body : null;
	}

	/**
	 * First (or last) value of the first of several Whois fields found.
	 *
	 * @param string $record Whois record text
	 * @param array  $names  Field names, case-insensitive, in order of preference
	 * @param bool   $last   Use the last occurrence instead of the first
	 * @return string Field value, or '' if none of the fields is present
	 */
	protected function field(string $record, array $names, bool $last): string
	{
		foreach ($names as $name)
		{
			if (preg_match_all('/^' . preg_quote($name, '/') . ':[ \t]*(\S[^\r\n]*)$/mi', $record, $matches) && $matches[1])
			{
				return trim($last ? end($matches[1]) : $matches[1][0]);
			}
		}

		return '';
	}

	/**
	 * Whether an address is public (not private or reserved).
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return bool
	 */
	protected function is_public(string $ip): bool
	{
		return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
	}

	/**
	 * Read a cached answer.
	 *
	 * @param string $type Kind of answer (whois, geo, host, security)
	 * @param string $ip   Address it is for
	 * @return mixed The cached value, or false if none
	 */
	protected function cache_get(string $type, string $ip)
	{
		return ((int) $this->config['whois_lookup_cache_ttl'] > 0) ? $this->cache->get($this->cache_key($type, $ip)) : false;
	}

	/**
	 * Keep an answer for the "Lookup cache time" set in the ACP (0 = don't keep).
	 *
	 * @param string $type  Kind of answer (whois, geo, host, security)
	 * @param string $ip    Address it is for
	 * @param mixed  $value Answer to keep
	 */
	protected function cache_put(string $type, string $ip, $value): void
	{
		$minutes = (int) $this->config['whois_lookup_cache_ttl'];
		if ($minutes > 0)
		{
			$this->cache->put($this->cache_key($type, $ip), $value, $minutes * 60);
		}
	}

	/**
	 * @param string $type Kind of answer
	 * @param string $ip   Address it is for
	 * @return string Cache entry name
	 */
	protected function cache_key(string $type, string $ip): string
	{
		return self::CACHE_PREFIX . $type . '_' . md5($ip);
	}
}
