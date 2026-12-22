<?php
/**
 *
 * Whois Lookup extension for the phpBB Forum Software package
 *
 * @copyright (c) 2026, phpBB Modders, https://www.phpbbmodders.com/
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace phpbbmodders\whois\event;

use phpbb\controller\helper;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event listener
 */
class listener implements EventSubscriberInterface
{
	/** @var helper */
	protected $helper;

	/**
	 * Constructor
	 *
	 * @param helper $helper Controller helper, builds the route URL
	 */
	public function __construct(helper $helper)
	{
		$this->helper = $helper;
	}

	/**
	 * @return array
	 */
	public static function getSubscribedEvents()
	{
		return [
			'core.viewonline_modify_user_row' => 'replace_whois_link',
		];
	}

	/**
	 * Point the Who is online "Whois" link at this extension's lookup.
	 *
	 * phpBB only shows the IP address and Whois link to admins (USER_IP is
	 * empty otherwise), so the link is only changed when it is shown.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function replace_whois_link($event)
	{
		$template_row = $event['template_row'];

		if (empty($template_row['USER_IP']))
		{
			return;
		}

		$template_row['U_WHOIS'] = $this->helper->route('phpbbmodders_whois_lookup', [
			'session_id' => $event['row']['session_id'],
		]);
		$event['template_row'] = $template_row;
	}
}
