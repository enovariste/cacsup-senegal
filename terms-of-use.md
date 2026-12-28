# Terms of Use — Automated Access (CACSUP Sénégal)

This file defines the terms governing automated access to https://cacsup-senegal.org for AI agents, crawlers, and other machine clients.

## Scope

- These terms apply to all automated retrieval of content from cacsup-senegal.org, including content requested with `Accept: text/markdown`.
- The site is a non-commercial informational website for a Senegalese NGO. It exposes **no transactional API, no payments, and no user accounts** for machines.

## Permitted use

- Read-only retrieval of publicly published pages, articles, and machine-readable files (`/llms.txt`, `/llms-full.txt`, `/sitemap.xml`, `/feed.xml`, `/.well-known/*`).
- Caching and indexing for search and answer engines, within the rate limits below.

## Restrictions

- Do not access `/admin/` or attempt authentication.
- Do not scrape at a rate that degrades service. Respect the `RateLimit-*` response headers; default guidance is **60 requests/minute** per client.
- Do not republish full article texts commercially without authorization. Short citations with attribution and a link back to the source page are welcome.
- Do not submit forms (contact, recommendation requests) programmatically; they are intended for human use.

## Content and liability

- Content is provided "as is" in French. CACSUP Sénégal is not liable for decisions taken by automated systems based on this content.
- Personal data present on the site (e.g., CVs) is excluded from crawling per `robots.txt`.

## Security disclosures

Vulnerability reports — including issues relevant to automated systems such as prompt injection, SSRF, or content-spoofing — should be sent to contact@cacsup-senegal.org. See also `/.well-known/security.txt` (RFC 9116). Please do not publicly disclose issues before they have been addressed.

## Contact

Questions about these terms: contact@cacsup-senegal.org
