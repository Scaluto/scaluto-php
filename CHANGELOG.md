# Changelog

All notable changes to this package will be documented in this file. The
format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - Unreleased

Initial release.

### Added

- Full coverage of the `/v1` API surface documented in `openapi/openapi.json`:
  account, renders, documents, templates (+ versions, import, generate),
  assets, workflows (+ runs), bulk jobs, connections, projects, folders,
  fonts, members, audit log, plan, usage, credits ledger, events, and
  webhooks (+ deliveries).
- Cursor-based pagination via `Scaluto\Pagination\Page`: a manual
  `getNextPage()` and a lazy, auto-paginating `items(): \Generator`
  (`foreach ($page->items() as $x) { ... }`), plus `toArray()`.
- `Idempotency-Key` support on every creating `POST` the API documents
  (`renders.create`, `templates.create`, `templates.import`,
  `templates.generate`, `assets.create`, `workflows.create`,
  `bulk_jobs.create`, `documents.create`).
- `createAndPoll()` / `poll()` helpers for renders, documents, and workflow
  runs, with configurable interval/timeout.
- A typed exception hierarchy rooted at `Scaluto\Exception\ScalutoException`,
  with one subclass per documented error code, plus connection and timeout
  exceptions for network failures.
- `Scaluto\Webhooks\Signature::verifyRenderWebhook()` and
  `::verifyEndpointDelivery()` for both of the API's webhook-signing
  schemes, with timing-safe comparison and secret-rotation support.
- Zero required runtime Composer dependencies: a `curl`-based HTTP
  transport built on PHP's `curl` extension.
- Generated, readonly DTOs under `Scaluto\Generated\` for every response
  schema in the OpenAPI spec, kept separate from the hand-written
  transport/resource code.
