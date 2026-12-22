# Whois Lookup

[![Tests](https://github.com/phpbbmodders/whois/actions/workflows/tests.yml/badge.svg)](https://github.com/phpbbmodders/whois/actions/workflows/tests.yml) [![Lint](https://github.com/phpbbmodders/whois/actions/workflows/lint.yml/badge.svg)](https://github.com/phpbbmodders/whois/actions/workflows/lint.yml)

Replaces the Who is online Whois popup with a lookup that asks the right regional registry and shows the IP address's location.

## Features

- The **Whois** link next to each IP address on the Who is online page opens this extension's lookup instead of phpBB's own. No template edits, so it works with any style.
- The Whois record comes from the registry that owns the address (ARIN, RIPE, APNIC, LACNIC or AFRINIC). IANA is asked first, and its answer names the registry. IPv4 and IPv6 both work.
- ARIN records are shown in full: organization, address and contacts.
- A location box shows the country, region, city, postal code and coordinates, from [ip-api.com](https://ip-api.com/).
- Admins only, like phpBB's own popup. The address is read from the session, so the page can't be used to look up any address.

## Privacy

Each lookup sends the IP address to:

- **ip-api.com**, over plain HTTP (its free service has no HTTPS), for the location. Private and reserved addresses are not sent.
- **flagcdn.com**, through the admin's browser, which loads the country flag.
- **IANA and one regional registry**, on port 43, for the Whois record. phpBB's own Whois popup also sends the address to a registry.

## Requirements

- phpBB 3.3.19 or later, including phpBB 4.0
- PHP 8.1 or later
- The server must be able to connect out on port 43 (Whois) and port 80 (ip-api.com).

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

- Based on the [Your own Whois function](https://phpbb3bbcodes.com/snippet-your-own-whois-function-t3112) snippet from phpBB3 BBCodes.
- Code, review and documentation assisted by [Claude](https://www.anthropic.com/claude).

## License

This extension is licensed under the **GNU General Public License v2.0**.

See [license.txt](license.txt) for more information.
