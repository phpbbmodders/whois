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

use phpbb\config\config;
use phpbb\language\language;
use phpbb\log\log_interface;
use phpbb\request\request;
use phpbb\template\template;
use phpbb\user;

/**
 * ACP settings page: overlay, cache times, VPN flags and the map
 */
class acp_controller
{
	/** Longest lookup cache time, in minutes (one week) */
	const MAX_CACHE_TTL = 10080;

	/** Shortest and longest Tor list cache time, in minutes */
	const MIN_TOR_TTL = 5;
	const MAX_TOR_TTL = 1440;

	/** @var config */
	protected $config;

	/** @var language */
	protected $language;

	/** @var log_interface */
	protected $log;

	/** @var request */
	protected $request;

	/** @var template */
	protected $template;

	/** @var user */
	protected $user;

	/** @var string URL of this ACP page */
	protected $u_action;

	/**
	 * Constructor
	 *
	 * @param config        $config   Board configuration
	 * @param language      $language Language strings
	 * @param log_interface $log      Admin log
	 * @param request       $request  Form input
	 * @param template      $template Template engine
	 * @param user          $user     Current user
	 */
	public function __construct(config $config, language $language, log_interface $log, request $request, template $template, user $user)
	{
		$this->config = $config;
		$this->language = $language;
		$this->log = $log;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	/**
	 * @param string $u_action URL of this ACP page
	 */
	public function set_page_url($u_action)
	{
		$this->u_action = $u_action;
	}

	/**
	 * Show the settings form and save it when submitted.
	 *
	 * Invalid values are reported and nothing is saved; the form keeps what
	 * was entered so it can be corrected.
	 */
	public function display_options()
	{
		$this->language->add_lang('acp_whois', 'phpbbmodders/whois');

		add_form_key('phpbbmodders_whois_acp');

		$settings = [
			'whois_lookup_overlay'		=> (bool) $this->config['whois_lookup_overlay'],
			'whois_lookup_cache_ttl'	=> (int) $this->config['whois_lookup_cache_ttl'],
			'whois_lookup_tor_ttl'		=> (int) $this->config['whois_lookup_tor_ttl'],
			'whois_lookup_security'		=> (bool) $this->config['whois_lookup_security'],
			'whois_lookup_ipapi_key'	=> (string) $this->config['whois_lookup_ipapi_key'],
			'whois_lookup_map'			=> (bool) $this->config['whois_lookup_map'],
		];
		$errors = [];

		if ($this->request->is_set_post('submit'))
		{
			if (!check_form_key('phpbbmodders_whois_acp'))
			{
				trigger_error($this->language->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}

			$settings = [
				'whois_lookup_overlay'		=> $this->request->variable('whois_lookup_overlay', 0) === 1,
				'whois_lookup_cache_ttl'	=> $this->request->variable('whois_lookup_cache_ttl', 0),
				'whois_lookup_tor_ttl'		=> $this->request->variable('whois_lookup_tor_ttl', 0),
				'whois_lookup_security'		=> $this->request->variable('whois_lookup_security', 0) === 1,
				'whois_lookup_ipapi_key'	=> trim($this->request->variable('whois_lookup_ipapi_key', '')),
				'whois_lookup_map'			=> $this->request->variable('whois_lookup_map', 0) === 1,
			];

			if ($settings['whois_lookup_cache_ttl'] < 0 || $settings['whois_lookup_cache_ttl'] > self::MAX_CACHE_TTL)
			{
				$errors[] = $this->language->lang('ACP_WHOIS_LOOKUP_CACHE_TTL_INVALID', self::MAX_CACHE_TTL);
			}

			if ($settings['whois_lookup_tor_ttl'] < self::MIN_TOR_TTL || $settings['whois_lookup_tor_ttl'] > self::MAX_TOR_TTL)
			{
				$errors[] = $this->language->lang('ACP_WHOIS_LOOKUP_TOR_TTL_INVALID', self::MIN_TOR_TTL, self::MAX_TOR_TTL);
			}

			// ipapi.is keys are letters, digits, dots, dashes and underscores
			if (!preg_match('/^[A-Za-z0-9._-]{0,128}$/', $settings['whois_lookup_ipapi_key']))
			{
				$errors[] = $this->language->lang('ACP_WHOIS_LOOKUP_KEY_INVALID');
			}
			else if ($settings['whois_lookup_security'] && $settings['whois_lookup_ipapi_key'] === '')
			{
				$errors[] = $this->language->lang('ACP_WHOIS_LOOKUP_KEY_REQUIRED');
			}

			if (!$errors)
			{
				foreach ($settings as $name => $value)
				{
					$this->config->set($name, is_bool($value) ? (int) $value : $value);
				}

				$this->log->add('admin', $this->user->data['user_id'], $this->user->ip, 'LOG_WHOIS_LOOKUP_SETTINGS');

				trigger_error($this->language->lang('ACP_WHOIS_LOOKUP_SAVED') . adm_back_link($this->u_action));
			}
		}

		$this->template->assign_vars([
			'S_ERROR'						=> (bool) $errors,
			'ERROR_MSG'						=> implode('<br />', $errors),

			'S_WHOIS_LOOKUP_OVERLAY'		=> $settings['whois_lookup_overlay'],
			'WHOIS_LOOKUP_CACHE_TTL'		=> $settings['whois_lookup_cache_ttl'],
			'WHOIS_LOOKUP_TOR_TTL'			=> $settings['whois_lookup_tor_ttl'],
			'S_WHOIS_LOOKUP_SECURITY'		=> $settings['whois_lookup_security'],
			'WHOIS_LOOKUP_IPAPI_KEY'		=> $settings['whois_lookup_ipapi_key'],
			'S_WHOIS_LOOKUP_MAP'			=> $settings['whois_lookup_map'],
			'WHOIS_LOOKUP_MAX_CACHE_TTL'	=> self::MAX_CACHE_TTL,
			'WHOIS_LOOKUP_MIN_TOR_TTL'		=> self::MIN_TOR_TTL,
			'WHOIS_LOOKUP_MAX_TOR_TTL'		=> self::MAX_TOR_TTL,

			'U_ACTION'						=> $this->u_action,
		]);
	}
}
