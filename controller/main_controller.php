<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbbmodders\whois\controller;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\db\driver\driver_interface;
use phpbb\exception\http_exception;
use phpbb\language\language;
use phpbb\template\template;
use phpbbmodders\whois\service\lookup;
use Symfony\Component\HttpFoundation\Response;

/**
 * Whois popup for one Who is online session
 */
class main_controller
{
	/** @var auth */
	protected $auth;

	/** @var config */
	protected $config;

	/** @var driver_interface */
	protected $db;

	/** @var helper */
	protected $helper;

	/** @var language */
	protected $language;

	/** @var template */
	protected $template;

	/** @var lookup */
	protected $lookup;

	/** @var string */
	protected $sessions_table;

	/**
	 * Constructor
	 *
	 * @param auth             $auth           Permissions of the current user
	 * @param config           $config         Board configuration (map setting)
	 * @param driver_interface $db             Database connection
	 * @param helper           $helper         Controller helper, renders the page
	 * @param language         $language       Language strings
	 * @param template         $template       Template engine
	 * @param lookup           $lookup         Whois and location lookups
	 * @param string           $sessions_table Sessions table name
	 */
	public function __construct(auth $auth, config $config, driver_interface $db, helper $helper, language $language, template $template, lookup $lookup, string $sessions_table)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->helper = $helper;
		$this->language = $language;
		$this->template = $template;
		$this->lookup = $lookup;
		$this->sessions_table = $sessions_table;
	}

	/**
	 * Show the Whois record and location for a session's IP address.
	 *
	 * Admins only, as in phpBB's own Whois popup. The IP address is read
	 * from the session, so the page can't be used to look up any address.
	 *
	 * @param string $session_id Session id from the Who is online list
	 * @return Response
	 * @throws http_exception 403 for non-admins
	 */
	public function handle(string $session_id): Response
	{
		$this->language->add_lang('memberlist');
		$this->language->add_lang('whois', 'phpbbmodders/whois');

		if (!$this->auth->acl_get('a_'))
		{
			$this->language->add_lang('acp/common');
			throw new http_exception(403, 'NO_ADMIN');
		}

		$sql = 'SELECT session_ip
			FROM ' . $this->sessions_table . "
			WHERE session_id = '" . $this->db->sql_escape($session_id) . "'";
		$result = $this->db->sql_query($sql);
		$ip = (string) $this->db->sql_fetchfield('session_ip');
		$this->db->sql_freeresult($result);

		if ($ip === '')
		{
			$this->template->assign_var('WHOIS_LOOKUP_ERROR', $this->language->lang('WHOIS_LOOKUP_NO_SESSION'));
			return $this->helper->render('whois_lookup.html', $this->language->lang('WHOIS'));
		}

		$whois = $this->lookup->whois($ip);
		$summary = $this->lookup->summary($whois['response'], $whois['server']);
		$location = $this->lookup->location($ip);
		$tor = $this->lookup->is_tor_exit($ip);

		// ARIN records often leave OriginAS empty; ip-api.com knows the ASN
		if ($summary['asn'] === '' && $location !== null)
		{
			$summary['asn'] = $location['asn'];
		}
		$security = $this->lookup->security($ip);

		$this->template->assign_vars([
			'WHOIS_LOOKUP_IP'			=> $ip,
			'WHOIS_LOOKUP_SERVER'		=> $whois['server'],
			'WHOIS_LOOKUP_ERROR'		=> ($whois['error'] !== '') ? $this->language->lang('WHOIS_LOOKUP_CONNECT_ERROR', $whois['server'], $this->escape($whois['error'])) : '',

			'WHOIS_LOOKUP_HOSTNAME'		=> $this->escape($this->lookup->hostname($ip)),
			'WHOIS_LOOKUP_ASN'			=> $this->escape($summary['asn']),
			'WHOIS_LOOKUP_NETWORK'		=> $this->escape($summary['network']),
			'WHOIS_LOOKUP_ORGANIZATION'	=> $this->escape($summary['organization']),
			'WHOIS_LOOKUP_ABUSE'		=> $this->escape($summary['abuse']),
			'WHOIS_LOOKUP_TOR'			=> $this->language->lang(($tor === null) ? 'WHOIS_LOOKUP_UNKNOWN' : ($tor ? 'YES' : 'NO')),
			'S_WHOIS_LOOKUP_TOR'		=> $tor === true,

			'S_WHOIS_LOOKUP_SECURITY'	=> $security !== null,
			'S_WHOIS_LOOKUP_LOCATION'	=> $location !== null,
		]);

		if ($security !== null)
		{
			$this->template->assign_vars([
				'WHOIS_LOOKUP_VPN'			=> $this->language->lang($security['vpn'] ? 'YES' : 'NO'),
				'WHOIS_LOOKUP_PROXY'		=> $this->language->lang($security['proxy'] ? 'YES' : 'NO'),
				'WHOIS_LOOKUP_DATACENTER'	=> $this->language->lang($security['datacenter'] ? 'YES' : 'NO'),
				'WHOIS_LOOKUP_COMPANY_TYPE'	=> $this->escape($security['company_type']),
				'S_WHOIS_LOOKUP_FLAGGED'	=> $security['vpn'] || $security['proxy'],
			]);
		}

		// One block per line, so the template can wrap long lines with a
		// hanging indent instead of making the popup scroll sideways
		$lines = ($whois['response'] === '') ? [] : preg_split('/\r\n|\r|\n/', rtrim($whois['response']));
		foreach ($lines as $line)
		{
			$this->template->assign_block_vars('whois_line', [
				'TEXT'		=> $this->escape($line),
				'INDENT'	=> $this->value_column($line),
			]);
		}

		if ($location !== null)
		{
			$lat_lon = rawurlencode($location['lat'] . ',' . $location['lon']);

			$this->template->assign_vars([
				'WHOIS_LOOKUP_COUNTRY'		=> $this->escape($location['country']),
				'WHOIS_LOOKUP_COUNTRY_CODE'	=> $location['country_code'],
				'WHOIS_LOOKUP_REGION'		=> $this->escape($location['region']),
				'WHOIS_LOOKUP_CITY'			=> $this->escape($location['city']),
				'WHOIS_LOOKUP_POSTAL'		=> $this->escape($location['postal']),
				'WHOIS_LOOKUP_COORDINATES'	=> $this->language->lang('WHOIS_LOOKUP_LAT_LON', $location['lat'], $location['lon']),
				'U_WHOIS_LOOKUP_MAP'		=> 'https://www.google.com/maps?q=' . $lat_lon,
				// The embedded map loads Google in the admin's browser, so it is off unless enabled in the ACP
				'U_WHOIS_LOOKUP_MAP_EMBED'	=> $this->config['whois_lookup_map'] ? 'https://www.google.com/maps?q=' . $lat_lon . '&amp;z=12&amp;output=embed' : '',
			]);
		}

		return $this->helper->render('whois_lookup.html', $this->language->lang('WHOIS'));
	}

	/**
	 * Escape text from an outside service for HTML output; phpBB templates
	 * do not escape variables themselves.
	 *
	 * @param string $text Untrusted text
	 * @return string
	 */
	protected function escape(string $text): string
	{
		return utf8_htmlspecialchars($text);
	}

	/**
	 * Find where a record line's value starts, so a wrapped line can continue
	 * under the value rather than under the field name.
	 *
	 * "OrgName:        Google LLC" gives 16. Lines without a "Name: value"
	 * layout, or with a very long field name, get a small fixed indent.
	 *
	 * @param string $line One line of a Whois record
	 * @return int Indent in characters
	 */
	protected function value_column(string $line): int
	{
		if (preg_match('/^(\s*[^\s:][^:]{0,30}:\s+)\S/', $line, $match) && strlen($match[1]) <= 32)
		{
			return strlen($match[1]);
		}

		return 4;
	}
}
