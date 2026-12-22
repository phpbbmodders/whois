<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbbmodders\whois\migrations;

/**
 * Adds the lookup settings and their ACP page.
 */
class m1_settings extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['whois_lookup_cache_ttl']);
	}

	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	public function update_data()
	{
		return [
			// Open lookups in an in-page overlay instead of a popup window
			['config.add', ['whois_lookup_overlay', 1]],
			// Minutes lookups are kept in phpBB's cache; 0 = not kept
			['config.add', ['whois_lookup_cache_ttl', 60]],
			// Minutes the Tor exit list is kept before it is downloaded again
			['config.add', ['whois_lookup_tor_ttl', 30]],
			// VPN/proxy/datacenter flags from ipapi.is, and its API key
			['config.add', ['whois_lookup_security', 0]],
			['config.add', ['whois_lookup_ipapi_key', '']],
			// Embedded Google map in the lookup
			['config.add', ['whois_lookup_map', 0]],

			['module.add', ['acp', 'ACP_CAT_DOT_MODS', 'ACP_WHOIS_LOOKUP']],
			['module.add', ['acp', 'ACP_WHOIS_LOOKUP', [
				'module_basename'	=> '\phpbbmodders\whois\acp\main_module',
				'modes'				=> ['settings'],
			]]],
		];
	}
}
