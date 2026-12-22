# Changelog

## v2026.12.22

### Features

- **ui:** refresh the home and about pages ([#78](https://github.com/stagerightlabs/woso-rss-relay/pull/78))
- **sites:** allow hiding a site from the home page ([#76](https://github.com/stagerightlabs/woso-rss-relay/pull/76))
- **parsing:** add a Denver Summit parser ([#74](https://github.com/stagerightlabs/woso-rss-relay/pull/74))
- **parsing:** add an NC Courage parser ([#73](https://github.com/stagerightlabs/woso-rss-relay/pull/73))
- **console:** add relay:articles ([#71](https://github.com/stagerightlabs/woso-rss-relay/pull/71))
- **console:** add relay:status ([#70](https://github.com/stagerightlabs/woso-rss-relay/pull/70))
- **console:** add relay:url ([#69](https://github.com/stagerightlabs/woso-rss-relay/pull/69))
- **console:** check stale directives and Last-Modified in relay:routes ([#66](https://github.com/stagerightlabs/woso-rss-relay/pull/66))
- add stale caching directives and Last-Modified to feeds ([#65](https://github.com/stagerightlabs/woso-rss-relay/pull/65))
- **console:** purge feed URLs from Cloudflare after the gather ([#64](https://github.com/stagerightlabs/woso-rss-relay/pull/64))
- **console:** add relay:routes ([#63](https://github.com/stagerightlabs/woso-rss-relay/pull/63))
- **console:** add relay:feeds ([#61](https://github.com/stagerightlabs/woso-rss-relay/pull/61))
- **console:** add relay:remove for clearing bad articles ([#60](https://github.com/stagerightlabs/woso-rss-relay/pull/60))
- **console:** add relay:fixture ([#59](https://github.com/stagerightlabs/woso-rss-relay/pull/59))
- **console:** add relay:sites and relay:inspect ([#58](https://github.com/stagerightlabs/woso-rss-relay/pull/58))
- **deploy:** add command to purge relay's Cloudflare cache ([#54](https://github.com/stagerightlabs/woso-rss-relay/pull/54))

### Bug Fixes

- **parsing:** add images to the NWSL, Courage and Gotham feeds ([#75](https://github.com/stagerightlabs/woso-rss-relay/pull/75))
- **parsing:** repair the NWSL index and images ([#72](https://github.com/stagerightlabs/woso-rss-relay/pull/72))
- **sites:** use the Montreal Roses YouTube channel ([#67](https://github.com/stagerightlabs/woso-rss-relay/pull/67))
- review and repair every relay feed source ([#62](https://github.com/stagerightlabs/woso-rss-relay/pull/62))
- **parsing:** restore Thorns article titles and dates ([#57](https://github.com/stagerightlabs/woso-rss-relay/pull/57))
- **config:** use JSON sessions and restrict cache unserialization ([#56](https://github.com/stagerightlabs/woso-rss-relay/pull/56))
- **http:** drop CSP nonce so HTML ETags are stable ([#55](https://github.com/stagerightlabs/woso-rss-relay/pull/55))

### Security

- **deps:** update composer packages with security advisories ([#68](https://github.com/stagerightlabs/woso-rss-relay/pull/68))

### Documentation

- **about:** point feed requests to GitHub issues ([#77](https://github.com/stagerightlabs/woso-rss-relay/pull/77))
