<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

/**
* DO NOT CHANGE
*/
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

$lang = array_merge($lang, [
	'ACP_WHOIS_LOOKUP_SETTINGS_EXPLAIN'	=> 'Settings for the Whois lookup opened from the IP address links on the Who is online page.',

	'ACP_WHOIS_LOOKUP_DISPLAY'			=> 'Display',
	'ACP_WHOIS_LOOKUP_OVERLAY'			=> 'Open in the page',
	'ACP_WHOIS_LOOKUP_OVERLAY_EXPLAIN'	=> 'Show the lookup in a box on the Who is online page. With No, it opens in a popup window, as in phpBB itself.',
	'ACP_WHOIS_LOOKUP_MAP'				=> 'Show a map',
	'ACP_WHOIS_LOOKUP_MAP_EXPLAIN'		=> 'Embed a Google map of the location in the lookup. The map is loaded from Google by the admin’s browser. With No, only a “View on map” link is shown.',

	'ACP_WHOIS_LOOKUP_CACHE'			=> 'Cache',
	'ACP_WHOIS_LOOKUP_CACHE_TTL'		=> 'Lookup cache time',
	'ACP_WHOIS_LOOKUP_CACHE_TTL_EXPLAIN'	=> 'How long a lookup’s results are kept, so looking up the same address again does not ask the outside services again. 0 keeps nothing. Purging the board cache removes them at once.',
	'ACP_WHOIS_LOOKUP_TOR_TTL'			=> 'Tor list cache time',
	'ACP_WHOIS_LOOKUP_TOR_TTL_EXPLAIN'	=> 'How long the Tor Project’s list of exit nodes is kept before it is downloaded again.',

	'ACP_WHOIS_LOOKUP_SECURITY_LEGEND'	=> 'VPN and proxy detection',
	'ACP_WHOIS_LOOKUP_SECURITY'			=> 'Check for VPN, proxy and datacenter',
	'ACP_WHOIS_LOOKUP_SECURITY_EXPLAIN'	=> 'Ask ipapi.is whether the address belongs to a VPN, a proxy or a datacenter. Each lookup sends the address to ipapi.is.',
	'ACP_WHOIS_LOOKUP_KEY'				=> 'ipapi.is API key',
	'ACP_WHOIS_LOOKUP_KEY_EXPLAIN'		=> 'Required for the check above. A free account at ipapi.is gives 1,000 lookups a day.',

	'ACP_WHOIS_LOOKUP_CACHE_TTL_INVALID'	=> 'The lookup cache time must be between 0 and %d minutes.',
	'ACP_WHOIS_LOOKUP_TOR_TTL_INVALID'	=> 'The Tor list cache time must be between %1$d and %2$d minutes.',
	'ACP_WHOIS_LOOKUP_KEY_INVALID'		=> 'The ipapi.is API key may only contain letters, digits, dots, dashes and underscores.',
	'ACP_WHOIS_LOOKUP_KEY_REQUIRED'		=> 'Enter an ipapi.is API key to turn on the VPN and proxy check.',
	'ACP_WHOIS_LOOKUP_SAVED'			=> 'Whois Lookup settings saved.',
]);
