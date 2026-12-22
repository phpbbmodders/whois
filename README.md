# Whois Lookup

[![Tests](https://github.com/phpbbmodders/whois/actions/workflows/tests.yml/badge.svg)](https://github.com/phpbbmodders/whois/actions/workflows/tests.yml) [![Lint](https://github.com/phpbbmodders/whois/actions/workflows/lint.yml/badge.svg)](https://github.com/phpbbmodders/whois/actions/workflows/lint.yml)

Replaces the Who is online Whois popup with a lookup that asks the right regional registry and shows the IP address's location, host name and Tor status.

## Features

- The **Whois** link next to each IP address on the Who is online page opens this extension's lookup instead of phpBB's own. No template edits, so it works with any style.
- The lookup opens in a box on the page (optional; otherwise in a popup window, as in phpBB).
- A summary at the top: host name (reverse DNS), ASN, network, organization, abuse contact, and whether the address is a Tor exit node (from the Tor Project's official list).
- The Whois record comes from the registry that owns the address (ARIN, RIPE, APNIC, LACNIC or AFRINIC). IANA is asked first, and its answer names the registry. IPv4 and IPv6 both work. Long lines wrap instead of scrolling sideways.
- A location box shows the country, region, city, postal code and coordinates, from [ip-api.com](https://ip-api.com/), with a "View on map" link.
- Optional: VPN, proxy and datacenter flags from [ipapi.is](https://ipapi.is/) (needs a free API key), and an embedded Google map.
- Results are kept in phpBB's cache for a time set in the ACP, so repeat lookups don't ask the outside services again.
- Admins only, like phpBB's own popup. The address is read from the session, so the page can't be used to look up any address.

## Settings

In **ACP → Extensions → Whois Lookup settings**:

| Setting | Default | What it does |
|---|---|---|
| Open in the page | Yes | Lookup in a box on the page; No = popup window |
| Show a map | No | Embedded Google map of the location |
| Lookup cache time | 60 minutes | How long results are kept; 0 = not kept |
| Tor list cache time | 30 minutes | How long the Tor exit list is kept (5–1440) |
| Check for VPN, proxy and datacenter | No | Ask ipapi.is; needs the API key below |
| ipapi.is API key | (empty) | A free ipapi.is account gives 1,000 lookups a day |

Purging the board cache removes all cached results at once.

## Privacy

Each lookup sends the IP address to:

- **ip-api.com**, over plain HTTP (its free service has no HTTPS), for the location. Private and reserved addresses are not sent.
- **IANA and one regional registry**, on port 43, for the Whois record. phpBB's own Whois popup also sends the address to a registry.
- **ipapi.is**, only when the VPN check is turned on.

The admin's browser also loads the country flag from **flagcdn.com**, and the map from **Google** when it is turned on. The Tor exit list is downloaded from **check.torproject.org**; the address being looked up is not sent there.

## Requirements

- phpBB 3.3.19 or later, including phpBB 4.0
- PHP 8.1 or later
- The server must be able to connect out on port 43 (Whois), port 80 (ip-api.com) and port 443 (Tor list, ipapi.is), with PHP's `allow_url_fopen` on.

## Installation

1. Download the extension and copy it to `ext/phpbbmodders/whois/`, or clone it there:
   ```
   git clone https://github.com/phpbbmodders/whois.git ext/phpbbmodders/whois/
   ```
2. Enable **Whois Lookup** in **ACP → Customise → Manage extensions**.

## Contributing

Contributions are welcome!

- **Bug reports**: [Open an issue](https://github.com/phpbbmodders/whois/issues).
- **Everything else** (questions, feature requests, ideas, general discussion): [Use Discussions](https://github.com/orgs/phpbbmodders/discussions), or the [community forum](https://www.phpbbmodders.com/community/).
- Pull requests are welcome for bug fixes or discussed features.

## Acknowledgments

- Based on the [Your own Whois function](https://phpbb3bbcodes.com/snippet-your-own-whois-function-t3112) snippet by SpIdErPiGgY on phpBB3 BBCodes, made into an extension with their permission. The summary, Tor check, VPN check, map and in-page overlay follow their newer version.
- Code, review and documentation assisted by [Claude](https://www.anthropic.com/claude).

## License

This extension is licensed under the **GNU General Public License v2.0**.

See [license.txt](license.txt) for more information.
