<?php

declare(strict_types=1);

/*
 * Writes every request GitHub documents for its REST API with the fields each may hold: describe.php <description>
 * <list>. The description is api.github.com.json of github.com/github/rest-api-description.
 */

[, $description, $list] = $argv;

$found = json_decode((string) file_get_contents($description), associative: true, flags: JSON_THROW_ON_ERROR);
$lines = [];

$fieldsOf = static function (array $schema) use (&$fieldsOf, $found): array {
    if (isset($schema['$ref'])) {
        return $fieldsOf($found['components']['schemas'][basename($schema['$ref'])]);
    }

    $choices = [...$schema['oneOf'] ?? [], ...$schema['anyOf'] ?? [], ...$schema['allOf'] ?? []];
    $names = array_merge(array_keys($schema['properties'] ?? []), ...array_map($fieldsOf, $choices));

    return array_values(array_unique($names));
};

$known = array_flip([
    'get',
    'post',
    'put',
    'patch',
    'delete',
]);

foreach ($found['paths'] as $path => $methods) {
    foreach (array_intersect_key($methods, $known) as $method => $request) {
        $schema = $request['requestBody']['content']['application/json']['schema'] ?? [];
        $fields = $fieldsOf($schema);

        sort($fields);

        $lines[] = json_encode(strtoupper($method)." {$path}", JSON_UNESCAPED_SLASHES).': '.json_encode($fields);
    }
}

file_put_contents($list, "{\n".implode(",\n", $lines)."\n}\n");
