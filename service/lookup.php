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

/**
 * Whois and location lookups for IP addresses.
 *
 * The Whois record comes from the regional registry that owns the address:
 * IANA is asked first, and its answer names that registry's Whois server.
 * The location comes from ip-api.com.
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
	const GEO_URL = 'http://ip-api.com/json/%s?fields=status,country,countryCode,regionName,city,zip,lat,lon';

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

		$server = $this->find_registry($ip);

		// ARIN returns only a short list of networks unless asked for full
		// details with "n + <ip>"
		$query = ($server === 'whois.arin.net') ? 'n + ' . $ip : $ip;

		$error = '';
		$response = $this->query($server, $query, $error);

		return ['server' => $server, 'response' => $response, 'error' => $error];
	}

	/**
	 * Look up where an IP address is.
	 *
	 * Private and reserved addresses are not looked up.
	 *
	 * @param string $ip IPv4 or IPv6 address
	 * @return array|null country, country_code (two lowercase letters or ''),
	 *                    region, city, postal, lat, lon; null if unknown
	 */
	public function location(string $ip): ?array
	{
		if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))
		{
			return null;
		}

		$context = stream_context_create(['http' => ['timeout' => self::TIMEOUT, 'ignore_errors' => true]]);
		$json = @file_get_contents(sprintf(self::GEO_URL, rawurlencode($ip)), false, $context);
		$data = ($json === false) ? null : json_decode($json, true);

		if (!is_array($data) || ($data['status'] ?? '') !== 'success')
		{
			return null;
		}

		$country_code = strtolower((string) ($data['countryCode'] ?? ''));

		return [
			'country'		=> (string) ($data['country'] ?? ''),
			'country_code'	=> preg_match('/^[a-z]{2}$/', $country_code) ? $country_code : '',
			'region'		=> (string) ($data['regionName'] ?? ''),
			'city'			=> (string) ($data['city'] ?? ''),
			'postal'		=> (string) ($data['zip'] ?? ''),
			'lat'			=> (float) ($data['lat'] ?? 0),
			'lon'			=> (float) ($data['lon'] ?? 0),
		];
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
}
