#!/usr/bin/env php
<?php

/**
 * Regenerates src/Generated/*.php (and src/Generated/Enum/*.php) from
 * openapi/openapi.json.
 *
 * This is a small, purpose-built generator for Scaluto's OpenAPI 3.1
 * document — not a general-purpose OpenAPI codegen tool. It understands
 * exactly the subset of JSON Schema this spec actually uses ($ref, allOf,
 * enum, const, nullable via `type: [T, "null"]`, arrays, objects,
 * additionalProperties) and nothing more. It is the PHP sibling of the
 * Node SDK's scripts/generate-types.ts — same scope, same philosophy,
 * reimplemented idiomatically rather than ported line for line.
 *
 * This file is meant to be run, not just read: `php scripts/generate-types.php`
 * regenerates every file under src/Generated/ from the vendored spec, and the
 * committed output in this repo IS that real output (diff it against git
 * after a spec change, don't trust this comment to describe it precisely).
 *
 * Deliberate, documented deviations from "one class per schema":
 *
 *   - Schemas named `*Request` (CreateRenderRequest, SaveWorkflowRequest, …)
 *     are NOT generated as classes. Every resource method in src/Resources/
 *     accepts request bodies as plain PHP arrays (with a documented
 *     `@param array{...}` shape) rather than builder DTOs.
 *   - A short hand-maintained list of additional schemas is skipped for the
 *     same "stays a plain array / isn't a public DTO" reason even though
 *     their name doesn't end in `Request` or match the list patterns below:
 *       - `Metadata` (a bare `additionalProperties: string` map).
 *       - `ErrorResponse` (the `{error: Error}` envelope) and `Error` itself
 *         — error bodies are handled entirely inside
 *         Scaluto\Exception\ExceptionFactory as plain arrays, never as a DTO.
 *       - `PageInput` — only ever appears nested inside
 *         CreateTemplateRequest/UpdateTemplateRequest's `pages` array; it is
 *         request material that happens not to end in `Request`.
 *     See $skip below. Any future schema with the same "request-only, oddly
 *     named" shape needs to be added here by hand; this generator has no
 *     general way to infer it.
 *   - The `_ListEnvelope` / `_ListOf_*` family (and the `*List` schemas that
 *     are just a bare $ref to one of those) folds into the single generic
 *     src/Generated/ListResponse.php, not one class per list type. That file
 *     is hand-written and this script never touches it — resource `list()`
 *     methods build a Scaluto\Pagination\Page from the raw envelope
 *     directly, so nothing ever references e.g. `RenderList` by name.
 *     `_ListOf_*` schemas are skipped by name pattern; `*List` schemas need
 *     no special casing because they have neither `properties` nor `allOf`
 *     of their own (they're a bare `$ref`), so the normal "nothing to
 *     generate" fallthrough already skips them.
 *   - A property whose schema has a sibling `enum` (inline, e.g.
 *     Render.status), OR whose schema is a bare `$ref` to a *named* schema
 *     that is itself nothing but `{type: string, enum: [...]}` (e.g.
 *     Workflow.trigger -> #/components/schemas/WorkflowTrigger), gets a
 *     backed enum written under src/Generated/Enum/, plus a
 *     `{property}Enum(): ?EnumType` accessor method on the DTO. The
 *     underlying property itself stays a plain `string` (not the enum type)
 *     so an as-yet-unreleased value from the API never breaks decoding
 *     (see docs/api.md#compatibility-promise) — `tryFrom()` just returns
 *     null for it instead.
 *   - A property that is nothing but a literal discriminator
 *     (`{"const": "..."}`, no `type`) — every schema's `object` field — is
 *     dropped entirely rather than generated as a `mixed $object` property
 *     nobody can usefully do anything with.
 *   - A property that is a `$ref` to a generated class (or an array of
 *     such refs) is decoded via that class's own `fromArray()` /
 *     `array_map(Class::fromArray(...), ...)` in the containing class's
 *     `fromArray()`, not left as a raw array — otherwise the readonly,
 *     non-`mixed`-typed property it's assigned to would reject the value
 *     at runtime. A `$ref` to one of the hand-skipped schemas above (e.g.
 *     `Metadata`) decays to plain `array` instead, since no class exists
 *     for it to instantiate.
 *   - `allOf: [$ref, {extra object}]` schemas (TemplateDetail extends
 *     Template, WorkflowDetail extends Workflow) generate a `final class
 *     ... extends Parent`. The parent schema (Template, Workflow) is
 *     therefore generated as a plain, non-final `class` instead of `final`
 *     — this script scans every schema's `allOf` up front to know which
 *     base schemas need to stay extensible before it decides on `final`.
 *   - A handful of methods genuinely cannot be derived from the schema at
 *     all — they're business logic, not a reshaping of data the schema
 *     already describes (e.g. "which statuses count as terminal" isn't
 *     expressed anywhere in openapi.json). Those live in the $extraMethods
 *     table below, by generated class name, and are spliced verbatim into
 *     the generated class body. This is intentionally the only place this
 *     script contains anything that isn't mechanically derived from the
 *     spec.
 *
 * Usage: php scripts/generate-types.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$specPath = $root . '/openapi/openapi.json';
$outDir = $root . '/src/Generated';

$spec = json_decode(file_get_contents($specPath), true, flags: JSON_THROW_ON_ERROR);
$schemas = $spec['components']['schemas'];

/** Schemas that intentionally stay hand-written arrays, not generated classes. */
$skip = ['_ListEnvelope', 'ErrorResponse', 'Metadata', 'Error', 'PageInput'];

/** A name that collides with a PHP/SDK concept and is renamed on the way out. */
$renames = [
    // Collides with Scaluto\Pagination\Page, which every list method actually returns.
    'Page' => 'TemplatePage',
];

/**
 * A short, explicit list of `SchemaName.property_name` pairs that the spec
 * types as a plain non-nullable `string` but that real responses omit or
 * send as null (e.g. a webhook secret that's only ever present on the
 * create/rotate response, never on a later read). The spec doesn't model
 * this, so it's hand-maintained here rather than derived.
 *
 * @var list<string>
 */
$forceNullable = [
    'Connection.last_error',
    'WebhookEndpoint.secret',
];

/**
 * Hand-maintained, non-schema-derivable methods, spliced verbatim into the
 * named generated class. Keep this table as small as possible — anything
 * that CAN be derived from the schema (enum accessors, nested fromArray()
 * calls, …) is handled generically above instead.
 *
 * @var array<string, list<string>>
 */
$extraMethods = [
    'Render' => [
        '',
        '    public function isTerminal(): bool',
        '    {',
        "        return \\in_array(\$this->status, ['completed', 'failed'], true);",
        '    }',
    ],
    'Document' => [
        '',
        '    public function isTerminal(): bool',
        '    {',
        "        return \\in_array(\$this->status, ['succeeded', 'partial', 'failed'], true);",
        '    }',
    ],
    'WorkflowRun' => [
        '',
        '    public function isTerminal(): bool',
        '    {',
        "        return \\in_array(\$this->status, ['succeeded', 'partial', 'failed', 'skipped'], true);",
        '    }',
    ],
    'Event' => [
        '',
        '    /** @return array<string, mixed>|null */',
        '    public function object(): ?array',
        '    {',
        "        return \$this->data['object'] ?? null;",
        '    }',
    ],
    'Me' => [
        '',
        '    public function isApiKeyCaller(): bool',
        '    {',
        '        return $this->key !== null;',
        '    }',
    ],
];

function class_name(string $name, array $renames): string
{
    return $renames[$name] ?? $name;
}

function is_list_of(string $name): ?string
{
    return preg_match('/^_ListOf_(.+)$/', $name, $m) === 1 ? $m[1] : null;
}

function ref_name(string $ref): string
{
    return preg_replace('~^#/components/schemas/~', '', $ref);
}

/** Is this schema nothing but `{type: string, enum: [...]}` — a named enum, not an object? */
function is_pure_enum_schema(array $schema): bool
{
    return ($schema['type'] ?? null) === 'string'
        && isset($schema['enum'])
        && !isset($schema['properties'])
        && !isset($schema['allOf']);
}

/** A bare literal discriminator (`{"const": "..."}`, no `type`) — drop it entirely. */
function is_discriminator_property(array $propSchema): bool
{
    return isset($propSchema['const']) && !isset($propSchema['type']);
}

function php_type(array $schema, array $schemas, array $skip, array $renames): string
{
    if (isset($schema['$ref'])) {
        $refName = ref_name($schema['$ref']);
        if (is_list_of($refName) !== null) {
            return 'ListResponse';
        }
        if (\in_array($refName, $skip, true)) {
            return 'array';
        }
        if (isset($schemas[$refName]) && is_pure_enum_schema($schemas[$refName])) {
            return 'string';
        }

        return class_name($refName, $renames);
    }

    if (isset($schema['type']) && is_array($schema['type'])) {
        $nonNull = array_values(array_filter($schema['type'], static fn ($t) => $t !== 'null'));
        $nullable = \count($nonNull) !== \count($schema['type']);
        $inner = $nonNull === [] ? 'mixed' : php_type(['type' => $nonNull[0]] + $schema, $schemas, $skip, $renames);

        return $nullable ? '?' . $inner : $inner;
    }

    return match ($schema['type'] ?? null) {
        'string' => 'string',
        'integer', 'number' => $schema['type'] === 'integer' ? 'int' : 'float',
        'boolean' => 'bool',
        'array' => 'array',
        'object' => 'array',
        default => 'mixed',
    };
}

/** Enum values discovered per schema, written to src/Generated/Enum/. */
$discoveredEnums = [];

function collect_enums(string $schemaName, array $properties, array $schemas, array &$discoveredEnums): void
{
    foreach ($properties as $propName => $propSchema) {
        if (isset($propSchema['$ref'])) {
            $refName = ref_name($propSchema['$ref']);
            if (isset($schemas[$refName]) && is_pure_enum_schema($schemas[$refName])) {
                $discoveredEnums[$refName] = $schemas[$refName]['enum'];
            }
            continue;
        }

        $values = $propSchema['enum'] ?? null;
        if (\is_array($values) && \is_string($values[0] ?? null)) {
            $enumClass = enum_class_name($schemaName, $propName);
            $discoveredEnums[$enumClass] = $values;
        }
    }
}

/** Resolves the enum class name an individual property's accessor should reference, if any. */
function enum_target_for_property(string $schemaName, string $propName, array $propSchema, array $schemas): ?string
{
    if (isset($propSchema['$ref'])) {
        $refName = ref_name($propSchema['$ref']);

        return (isset($schemas[$refName]) && is_pure_enum_schema($schemas[$refName])) ? $refName : null;
    }

    $values = $propSchema['enum'] ?? null;

    return (\is_array($values) && \is_string($values[0] ?? null)) ? enum_class_name($schemaName, $propName) : null;
}

function enum_class_name(string $schemaName, string $propName): string
{
    $pascalProp = str_replace('_', '', ucwords($propName, '_'));

    // A handful of names read better without the schema prefix repeated.
    $overrides = [
        'Render.status' => 'RenderStatus',
        'Document.status' => 'DocumentStatus',
        'DocumentPage.status' => 'DocumentPageStatus',
        'WorkflowRun.status' => 'WorkflowRunStatus',
        'WorkflowRun.fired_by' => 'WorkflowRunFiredBy',
        'BulkJob.status' => 'BulkJobStatus',
        'WebhookEndpoint.status' => 'WebhookEndpointStatus',
        'WebhookDelivery.status' => 'WebhookDeliveryStatus',
        'RenderOutput.mode' => 'OutputMode',
        'LedgerEntry.pool' => 'CreditPool',
    ];

    return $overrides["{$schemaName}.{$propName}"] ?? "{$schemaName}{$pascalProp}";
}

function pascal_case(string $snake): string
{
    return str_replace('_', '', ucwords($snake, '_'));
}

function camel_case(string $snake): string
{
    return lcfirst(pascal_case($snake));
}

/**
 * Builds everything render_class()/render_subclass() need for one property:
 * its PHP name/type, its constructor line, its fromArray() line (correctly
 * instantiating a nested generated class or array-of-class where relevant),
 * and the lines of an `{prop}Enum()` accessor if the property has one.
 * Returns null for a bare discriminator property, which the caller should
 * then drop entirely.
 *
 * @return array{
 *     phpName: string,
 *     ctorLine: string,
 *     plainCtorLine: string,
 *     fromArrayLine: string,
 *     enumMethodLines: list<string>,
 * }|null
 */
function process_property(
    string $schemaName,
    string $propName,
    array $propSchema,
    array $schemas,
    array $skip,
    array $renames,
    array $forceNullable = []
): ?array {
    if (is_discriminator_property($propSchema)) {
        return null;
    }

    $phpName = camel_case($propName);
    $type = php_type($propSchema, $schemas, $skip, $renames);
    if (\in_array("{$schemaName}.{$propName}", $forceNullable, true) && !str_starts_with($type, '?')) {
        $type = '?' . $type;
    }

    $isArrayOfRef = ($propSchema['type'] ?? null) === 'array' && isset($propSchema['items']['$ref']);
    $refTargetName = null;
    if ($isArrayOfRef) {
        $refTargetName = ref_name($propSchema['items']['$ref']);
    } elseif (isset($propSchema['$ref'])) {
        $refTargetName = ref_name($propSchema['$ref']);
    }

    $refIsGeneratedClass = $refTargetName !== null
        && !\in_array($refTargetName, $skip, true)
        && is_list_of($refTargetName) === null
        && !(isset($schemas[$refTargetName]) && is_pure_enum_schema($schemas[$refTargetName]));

    if ($isArrayOfRef && $refIsGeneratedClass) {
        $itemClass = class_name($refTargetName, $renames);
        $fromArrayExpr = "array_map({$itemClass}::fromArray(...), \$data['{$propName}'] ?? [])";
    } elseif (!$isArrayOfRef && isset($propSchema['$ref']) && $refIsGeneratedClass) {
        $refClass = class_name($refTargetName, $renames);
        $fromArrayExpr = "{$refClass}::fromArray(\$data['{$propName}'] ?? [])";
    } else {
        $fromArrayExpr = "\$data['{$propName}'] ?? null";
    }

    $enumTarget = enum_target_for_property($schemaName, $propName, $propSchema, $schemas);
    $enumMethodLines = [];
    if ($enumTarget !== null) {
        $enumMethodLines = [
            '',
            "    public function {$phpName}Enum(): ?Enum\\{$enumTarget}",
            '    {',
            "        return Enum\\{$enumTarget}::tryFrom(\$this->{$phpName} ?? '');",
            '    }',
        ];
    }

    return [
        'phpName' => $phpName,
        'ctorLine' => "        public readonly {$type} \${$phpName},",
        'plainCtorLine' => "        {$type} \${$phpName},",
        'fromArrayLine' => "            {$phpName}: {$fromArrayExpr},",
        'enumMethodLines' => $enumMethodLines,
    ];
}

/** @param list<string> $extraCodeLines */
function render_class(
    string $className,
    array $properties,
    string $schemaName,
    array $schemas,
    array $skip,
    array $renames,
    bool $final,
    array $extraCodeLines = [],
    array $forceNullable = []
): string {
    $ctorLines = [];
    $fromArrayLines = [];
    $enumMethodLines = [];
    foreach ($properties as $propName => $propSchema) {
        $info = process_property($schemaName, $propName, $propSchema, $schemas, $skip, $renames, $forceNullable);
        if ($info === null) {
            continue;
        }
        $ctorLines[] = $info['ctorLine'];
        $fromArrayLines[] = $info['fromArrayLine'];
        array_push($enumMethodLines, ...$info['enumMethodLines']);
    }

    $classKeyword = $final ? 'final class' : 'class';

    $lines = [];
    $lines[] = "{$classKeyword} {$className}";
    $lines[] = '{';
    $lines[] = '    public function __construct(';
    array_push($lines, ...$ctorLines);
    $lines[] = '    ) {';
    $lines[] = '    }';
    $lines[] = '';
    $lines[] = '    /** @param array<string, mixed> $data */';
    $lines[] = '    public static function fromArray(array $data): self';
    $lines[] = '    {';
    $lines[] = '        return new self(';
    array_push($lines, ...$fromArrayLines);
    $lines[] = '        );';
    $lines[] = '    }';
    array_push($lines, ...$enumMethodLines);
    array_push($lines, ...$extraCodeLines);
    $lines[] = '}';

    return implode("\n", $lines);
}

function render_subclass(
    string $className,
    string $parentClassName,
    string $parentSchemaName,
    array $parentProps,
    string $schemaName,
    array $ownProps,
    array $schemas,
    array $skip,
    array $renames,
    array $forceNullable = []
): string {
    $parentInfos = [];
    foreach ($parentProps as $propName => $propSchema) {
        $info = process_property($parentSchemaName, $propName, $propSchema, $schemas, $skip, $renames, $forceNullable);
        if ($info !== null) {
            $parentInfos[] = $info;
        }
    }

    $ownInfos = [];
    foreach ($ownProps as $propName => $propSchema) {
        $info = process_property($schemaName, $propName, $propSchema, $schemas, $skip, $renames, $forceNullable);
        if ($info !== null) {
            $ownInfos[] = $info;
        }
    }

    $parentArgs = implode(', ', array_map(static fn (array $i) => '$' . $i['phpName'], $parentInfos));

    $lines = [];
    $lines[] = "final class {$className} extends {$parentClassName}";
    $lines[] = '{';
    $lines[] = '    public function __construct(';
    // Parent-derived fields are plain (non-promoted) parameters here: Template
    // already declares and owns these as readonly properties, and a readonly
    // property can only ever be initialized once — redeclaring/promoting them
    // again in the subclass and then also forwarding to parent::__construct()
    // would try to initialize the same property twice and fatal at runtime.
    foreach ($parentInfos as $info) {
        $lines[] = $info['plainCtorLine'];
    }
    foreach ($ownInfos as $info) {
        $lines[] = $info['ctorLine'];
    }
    $lines[] = '    ) {';
    $lines[] = "        parent::__construct({$parentArgs});";
    $lines[] = '    }';
    $lines[] = '';
    $lines[] = '    /** @param array<string, mixed> $data */';
    $lines[] = '    public static function fromArray(array $data): static';
    $lines[] = '    {';
    $lines[] = '        return new static(';
    foreach ($parentInfos as $info) {
        $lines[] = $info['fromArrayLine'];
    }
    foreach ($ownInfos as $info) {
        $lines[] = $info['fromArrayLine'];
    }
    $lines[] = '        );';
    $lines[] = '    }';
    // Parent-level enum accessors are already defined (and inherited from) the
    // parent class; only own, extension-only properties need one here.
    foreach ($ownInfos as $info) {
        array_push($lines, ...$info['enumMethodLines']);
    }
    $lines[] = '}';

    return implode("\n", $lines);
}

function generate_class(
    string $name,
    array $schema,
    array $schemas,
    array $skip,
    array $renames,
    array $nonFinalParents,
    array $extraMethods,
    array $forceNullable,
    array &$discoveredEnums
): ?string {
    $className = class_name($name, $renames);

    if (isset($schema['allOf'])) {
        $refs = array_values(array_filter($schema['allOf'], static fn ($s) => isset($s['$ref'])));
        $extensions = array_values(array_filter($schema['allOf'], static fn ($s) => !isset($s['$ref'])));
        if (\count($refs) === 1 && \count($extensions) === 1) {
            $parentRefName = ref_name($refs[0]['$ref']);
            $parentClassName = class_name($parentRefName, $renames);
            $parentSchema = $schemas[$parentRefName];
            $ownProps = $extensions[0]['properties'] ?? [];
            collect_enums($name, $ownProps, $schemas, $discoveredEnums);

            return render_subclass(
                $className,
                $parentClassName,
                $parentRefName,
                $parentSchema['properties'] ?? [],
                $name,
                $ownProps,
                $schemas,
                $skip,
                $renames,
                $forceNullable
            );
        }
    }

    if (!isset($schema['properties'])) {
        return null;
    }

    collect_enums($name, $schema['properties'], $schemas, $discoveredEnums);
    $final = !isset($nonFinalParents[$name]);
    $extraCodeLines = $extraMethods[$className] ?? [];

    return render_class(
        $className,
        $schema['properties'],
        $name,
        $schemas,
        $skip,
        $renames,
        $final,
        $extraCodeLines,
        $forceNullable
    );
}

// A schema referenced as the single $ref half of another schema's `allOf`
// must come out as a plain, non-final `class` so that other schema can
// `extends` it.
$nonFinalParents = [];
foreach ($schemas as $schema) {
    if (!isset($schema['allOf'])) {
        continue;
    }
    $refs = array_values(array_filter($schema['allOf'], static fn ($s) => isset($s['$ref'])));
    if (\count($refs) === 1) {
        $nonFinalParents[ref_name($refs[0]['$ref'])] = true;
    }
}

$written = 0;
foreach ($schemas as $name => $schema) {
    if (\in_array($name, $skip, true) || is_list_of($name) !== null || str_ends_with($name, 'Request')) {
        continue;
    }

    $code = generate_class(
        $name,
        $schema,
        $schemas,
        $skip,
        $renames,
        $nonFinalParents,
        $extraMethods,
        $forceNullable,
        $discoveredEnums
    );
    if ($code === null) {
        continue;
    }

    $className = class_name($name, $renames);
    $header = <<<PHP
    <?php

    declare(strict_types=1);

    namespace Scaluto\\Generated;

    /**
     * Generated from openapi/openapi.json by scripts/generate-types.php.
     * Do not hand-edit — see the note at the top of that script.
     */

    PHP;

    file_put_contents("{$outDir}/{$className}.php", $header . $code . "\n");
    $written++;
}

foreach ($discoveredEnums as $enumName => $values) {
    $cases = implode("\n", array_map(
        static fn ($v) => '    case ' . pascal_case($v) . " = '{$v}';",
        $values,
    ));
    $code = <<<PHP
    <?php

    declare(strict_types=1);

    namespace Scaluto\\Generated\\Enum;

    /** Generated from openapi/openapi.json by scripts/generate-types.php. Do not hand-edit. */
    enum {$enumName}: string
    {
    {$cases}
    }

    PHP;
    file_put_contents("{$outDir}/Enum/{$enumName}.php", $code);
}

fwrite(STDOUT, sprintf("Generated %d classes and %d enums into %s\n", $written, \count($discoveredEnums), $outDir));
