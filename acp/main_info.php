<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbbmodders\whois\acp;

/**
 * ACP module information
 */
class main_info
{
	public function module()
	{
		return [
			'filename'	=> '\phpbbmodders\whois\acp\main_module',
			'title'		=> 'ACP_WHOIS_LOOKUP',
			'modes'		=> [
				'settings'	=> [
					'title'	=> 'ACP_WHOIS_LOOKUP_SETTINGS',
					'auth'	=> 'ext_phpbbmodders/whois && acl_a_board',
					'cat'	=> ['ACP_WHOIS_LOOKUP'],
				],
			],
		];
	}
}
