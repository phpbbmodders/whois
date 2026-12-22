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
	'WHOIS_LOOKUP_SUMMARY'			=> 'Summary',
	'WHOIS_LOOKUP_HOSTNAME'			=> 'Host name',
	'WHOIS_LOOKUP_ASN'				=> 'ASN',
	'WHOIS_LOOKUP_NETWORK'			=> 'Network',
	'WHOIS_LOOKUP_ORGANIZATION'		=> 'Organization',
	'WHOIS_LOOKUP_ABUSE'			=> 'Abuse contact',
	'WHOIS_LOOKUP_TOR_EXIT'			=> 'Tor exit node',
	'WHOIS_LOOKUP_VPN'				=> 'VPN',
	'WHOIS_LOOKUP_PROXY'			=> 'Proxy',
	'WHOIS_LOOKUP_DATACENTER'		=> 'Datacenter',
	'WHOIS_LOOKUP_COMPANY_TYPE'		=> 'Network type',
	'WHOIS_LOOKUP_NOT_AVAILABLE'	=> 'Not available',
	'WHOIS_LOOKUP_UNKNOWN'			=> 'Unknown',
	'WHOIS_LOOKUP_LOCATION'			=> 'Location',
	'WHOIS_LOOKUP_COUNTRY'			=> 'Country',
	'WHOIS_LOOKUP_REGION'			=> 'Region',
	'WHOIS_LOOKUP_CITY'				=> 'City',
	'WHOIS_LOOKUP_POSTAL'			=> 'Postal code',
	'WHOIS_LOOKUP_COORDINATES'		=> 'Coordinates',
	'WHOIS_LOOKUP_LAT_LON'			=> 'Lat %1$s, Lon %2$s',
	'WHOIS_LOOKUP_VIEW_MAP'			=> 'View on map',
	'WHOIS_LOOKUP_MAP'				=> 'Map of the location',
	'WHOIS_LOOKUP_SERVER'			=> 'Whois server',
	'WHOIS_LOOKUP_NO_SESSION'		=> 'This session has ended, so its IP address is no longer known.',
	'WHOIS_LOOKUP_CONNECT_ERROR'	=> 'Could not get the Whois record from %1$s: %2$s',
]);
