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
	'ACP_WHOIS_LOOKUP'			=> 'Whois Lookup',
	'ACP_WHOIS_LOOKUP_SETTINGS'	=> 'Whois Lookup settings',
	'LOG_WHOIS_LOOKUP_SETTINGS'	=> '<strong>Altered Whois Lookup settings</strong>',
]);
