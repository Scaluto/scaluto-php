#!/usr/bin/env php
<?php

/**
 * Checks whether the vendored openapi/openapi.json is stale relative to the
 * Scaluto backend's own copy (internal/openapi/openapi_test.go, in the
 * backend repo, enforces that *that* copy matches the live routes — this
 * script only checks that our vendored copy matches the backend's, not that
 * either matches production).
 *
 * Usage:
 *   SCALUTO_BACKEND_OPENAPI_PATH=../scaluto/docs/openapi.json php scripts/check-spec-sync.php
 *
 * With no path set, it just prints the vendored spec's version and a
 * content hash so a maintainer can compare by hand against the backend repo.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$vendoredPath = $root . '/openapi/openapi.json';

function content_hash(string $content): string
{
    return substr(hash('sha256', $content), 0, 12);
}

$vendored = file_get_contents($vendoredPath);
$vendoredSpec = json_decode($vendored, true, flags: JSON_THROW_ON_ERROR);
$backendPath = getenv('SCALUTO_BACKEND_OPENAPI_PATH') ?: null;

fwrite(STDOUT, sprintf("Vendored spec: version %s, sha256:%s\n", $vendoredSpec['info']['version'], content_hash($vendored)));

if ($backendPath === null) {
    fwrite(STDOUT, "Set SCALUTO_BACKEND_OPENAPI_PATH to the backend repo's docs/openapi.json to diff automatically. Skipping.\n");
    exit(0);
}

if (!is_file($backendPath)) {
    fwrite(STDERR, "SCALUTO_BACKEND_OPENAPI_PATH does not exist: {$backendPath}\n");
    exit(1);
}

$backend = file_get_contents($backendPath);
if (content_hash($backend) === content_hash($vendored)) {
    fwrite(STDOUT, "In sync.\n");
    exit(0);
}

fwrite(STDERR, implode("\n", [
    'Out of sync with the backend OpenAPI spec.',
    '',
    sprintf('  vendored: sha256:%s', content_hash($vendored)),
    sprintf('  backend:  sha256:%s', content_hash($backend)),
    '',
    'Run:',
    sprintf('  cp "%s" openapi/openapi.json', $backendPath),
    '  php scripts/generate-types.php',
    '  git diff --stat src/Generated',
    '',
    'Then review the diff, update any handwritten resource code the new/changed',
    'fields affect, and bump the package version according to semver before releasing.',
    '',
]));
exit(1);
