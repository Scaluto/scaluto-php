# Contributing

Thanks for considering a contribution to the Scaluto PHP SDK.

## Setup

```bash
git clone https://github.com/Scaluto/scaluto-php.git
cd scaluto-php
composer install
```

Requires PHP 8.1 or later, with the `curl` and `json` extensions (both
bundled with PHP by default).

## Why no HTTP client dependency

The non-negotiable goal for this SDK was "works with `composer require
scaluto/scaluto` and nothing else." Two designs satisfy that:

1. A thin wrapper around PHP's built-in `curl` extension, with zero
   Composer dependencies at all.
2. Depend only on the **interface** packages `psr/http-client` (PSR-18) and
   `psr/http-factory` (PSR-17) — letting a consumer bring their own client
   (Guzzle, Symfony HttpClient, …) — while shipping a built-in default
   implementation of those interfaces so the SDK still works out of the box.

This SDK takes the first approach. The second is the more fashionable
choice in the modern PHP ecosystem, but it was rejected here because the
"built-in default implementation" it requires is not actually free: PSR-18
only defines `ClientInterface::sendRequest(RequestInterface): ResponseInterface`,
and both `RequestInterface` and `ResponseInterface` come from `psr/http-message`
— which, like `psr/http-client`, ships *interfaces only*. There is no
dependency-free way to construct a `RequestInterface` to hand to a PSR-18
client without either depending on a concrete PSR-7 implementation (Guzzle's
`guzzlehttp/psr7`, `nyholm/psr7`, …) — which reintroduces exactly the
dependency this project set out to avoid — or hand-rolling a full PSR-7
message/URI/stream object graph from scratch, which is a meaningfully larger
surface to build and keep correct than this SDK's actual transport needs
(one request in, one response out, multipart upload, manual redirect
handling for the `Authorization`-header guarantee below). Given that
trade-off, a direct `curl` transport behind `Scaluto\Http\TransportInterface`
— a single, SDK-defined, one-method interface — was the simpler and more
honestly "zero dependency" choice, while still keeping the transport
swappable (and fully mockable in tests) through that interface.

If this calculus changes later (e.g. once a PSR-7 "reference"
implementation is uncontroversially ubiquitous), `TransportInterface` is the
seam a PSR-18 adapter would slot into without touching any resource class.

## Project layout

```
openapi/openapi.json      Vendored copy of Scaluto's OpenAPI 3.1 spec — the source of truth.
src/Generated/             Generated from openapi/openapi.json. Review before committing; see below.
src/Generated/Enum/        Backed enums for every documented status/enum value.
src/Http/                  Transport (curl), retries, redirects, auth headers — shared plumbing.
src/Pagination/            Page + Paginator — the cursor-pagination machinery every list() uses.
src/Polling/                Poller — the shared "poll until terminal" loop.
src/Exception/              The typed exception hierarchy.
src/Webhooks/                Webhook signature verification (both signing schemes).
src/Resources/               The ergonomic, hand-written public interface ($client->renders, ...).
src/Client.php               The SDK entry point.
scripts/                     The type generator and the spec-sync checker.
tests/                       PHPUnit tests (mocked HTTP via a fake Transport — no real API key needed).
examples/                    Runnable usage examples.
```

`src/Generated/` and everything under `src/Resources/`, `src/Http/`,
`src/Pagination/`, `src/Polling/`, `src/Exception/`, `src/Webhooks/` are a
deliberate split: generated code never carries hand-written logic, and
hand-written code never duplicates a type the spec already defines. If you
need to add a field, fix the spec (upstream, in the backend repo) and
regenerate — don't hand-edit a file under `src/Generated/`.

Request bodies are plain PHP arrays, documented with a `@param array{...}`
PHPDoc shape on each resource method, rather than generated builder DTOs —
see the comment at the top of `scripts/generate-types.php` for why that
split (response objects get real classes; request bodies stay arrays you
assemble and pass straight through to `json_encode()`).

## Common tasks

```bash
composer test            # Run the unit test suite (mocked HTTP, no credentials needed)
composer test:coverage   # With coverage
composer lint            # PHP_CodeSniffer (PSR-12)
composer lint:fix        # phpcbf, writing fixes
composer stan            # PHPStan static analysis
composer generate:types  # Regenerate src/Generated/* from openapi/openapi.json
composer spec:sync-check # Diff the vendored spec against the backend's copy
```

## Updating the SDK when the API changes

The vendored spec at `openapi/openapi.json` is a copy of the backend's
`docs/openapi.json`. When the backend adds or changes an endpoint:

1. Copy the updated spec in:
   ```bash
   cp ../scaluto/docs/openapi.json openapi/openapi.json
   # or, to check first whether it's actually out of date:
   SCALUTO_BACKEND_OPENAPI_PATH=../scaluto/docs/openapi.json composer spec:sync-check
   ```
2. Regenerate the types:
   ```bash
   composer generate:types
   ```
3. Review the diff in `src/Generated/`. A genuinely new field or endpoint
   needs matching hand-written support in `src/Resources/` — the generator
   only produces DTOs/enums, never resource methods, so a brand-new
   endpoint needs a new method added by hand (following the pattern of the
   existing resource classes).
4. Run `composer test` and `composer stan`. A removed/renamed field will
   surface as a static-analysis or test failure in whichever resource used it.
5. Update `CHANGELOG.md` and bump the version per semver (see below).

Per the API's own compatibility promise (docs/api.md#compatibility-promise),
`/v1` only ever adds fields, endpoints, and enum values — it never removes
or renames anything. That means a regenerate should, in practice, only ever
be additive; if a diff looks like a removal, double-check the spec before
assuming it's correct.

## Composer lock file

`composer.lock` is **not** committed, per standard Composer convention for a
library (as opposed to an application): this package's `composer.json`
constraints are what consumers resolve against, and a library's own lock
file doesn't influence that resolution. Each contributor and CI run
resolves and locks their own compatible dependency set locally.

## Versioning and releases

This package follows [Semantic Versioning](https://semver.org/):

- **Patch** (`0.1.x`): bug fixes, doc fixes, internal refactors.
- **Minor** (`0.x.0`): new resources, new optional parameters, new
  non-breaking fields — including routine spec regenerations.
- **Major** (`x.0.0`): anything that changes a public method's signature or
  removes something. Given the API's own `/v1` compatibility promise, this
  should be rare and SDK-side (e.g. dropping support for an old PHP version).

**Releases are never automated from every merge, or from any schedule.**
`.github/workflows/tag-release.yml` runs **only** on a maintainer manually
triggering it (`workflow_dispatch`, via the Actions tab or
`gh workflow run tag-release.yml -f version=X.Y.Z`). When run, it verifies
the version is in `CHANGELOG.md`, runs the full lint/stan/test suite, and
then creates and pushes a `vX.Y.Z` git tag and a GitHub Release — a
deliberate, human-triggered action every time, never a side effect of
merging a PR.

That workflow does **not** publish to Packagist. Packagist publishes a new
version when **its own webhook** (configured once, separately, on
https://packagist.org — not part of this repository, and not performed as
part of building this SDK) notices the new tag pushed to GitHub. In other
words: tagging is this repo's job; Packagist picking the tag up is a
separate piece of infrastructure a maintainer sets up once, outside of any
file checked in here.

## Pull requests

- Add or update tests for any behavior change.
- Run `composer lint && composer stan && composer test` before opening a
  PR — CI runs the same checks across PHP 8.1, 8.2 and 8.3.
- Keep hand-written code in `src/Resources/`, `src/Http/`, `src/Pagination/`,
  `src/Polling/`, `src/Exception/` and `src/Webhooks/`; never hand-edit
  `src/Generated/**` — regenerate it instead, so it never drifts from
  `openapi/openapi.json`.
