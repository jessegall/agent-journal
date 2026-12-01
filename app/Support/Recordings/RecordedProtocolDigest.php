<?php

declare(strict_types=1);

namespace App\Support\Recordings;

use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Hosts\HostProtocolRenderer;
use App\Values\FilePath;

/**
 * The parts of the host protocol a recording speaks: the calls its host made, the instructions it was handed, every
 * type and enum those reach, and the protocol's shared answers. A recording goes stale only when one of them changes.
 */
final readonly class RecordedProtocolDigest
{
    /**
     * The protocol's own parts every exchange answers through, whatever it calls.
     */
    private const array SHARED = [
        'version',
        'statuses',
        'refusals',
        'refusal_facts',
        'opening_claim_about',
        'placeholder_types',
        'refused_answer_names',
    ];

    /**
     * Instruction traits only the journal reads when it places an instruction; the host never sees them.
     */
    private const array JOURNAL_TRAITS = ['lasts_for_its_runs'];

    public function __construct(private Files $files) {}

    /**
     * The digest of the protocol parts these exchanges use.
     *
     * @param  list<CutExchange>  $exchanges
     */
    public function digestOf(array $exchanges): string
    {
        return self::digestAgainst(
            $this->files->readJson(FilePath::in(Place::Project, HostProtocolRenderer::PROTOCOL_FILE)),
            $exchanges,
        );
    }

    /**
     * The digest of the parts these exchanges use, in the protocol given, such as the file as it was when they ran.
     *
     * @param  array<string, mixed>  $protocol
     * @param  list<CutExchange>  $exchanges
     */
    public static function digestAgainst(array $protocol, array $exchanges): string
    {
        $allCalls = self::merged($protocol, 'calls');
        $allTypes = self::merged($protocol, 'types');
        $spoken = self::optionalNamesSpoken($allTypes, $exchanges);
        $types = array_map(fn (mixed $fields) => self::fieldsSpoken($fields, $spoken), $allTypes);
        $calls = self::callsUsed($exchanges, $allCalls);
        $instructions = self::instructionsUsed($exchanges, (array) $protocol['instructions']);

        $used = [
            'calls' => array_intersect_key($allCalls, array_flip($calls)),
            'instructions' => array_map(
                fn (array $traits) => array_diff_key($traits, array_flip(self::JOURNAL_TRAITS)),
                array_intersect_key((array) $protocol['instructions'], array_flip($instructions)),
            ),
        ];

        $reached = self::reached($used, $types, (array) $protocol['enums']);

        $parts = [
            ...array_intersect_key($protocol, array_flip(self::SHARED)),
            ...$used,
            'types' => array_intersect_key($types, array_flip($reached)),
            'enums' => array_intersect_key((array) $protocol['enums'], array_flip($reached)),
        ];

        ksort($parts);

        return hash('sha256', (string) json_encode($parts, JSON_UNESCAPED_SLASHES));
    }

    /**
     * A type's fields as the exchanges spoke them: an optional field whose name no exchange holds was never sent, so
     * adding one leaves a recording fresh.
     *
     * @param  array<string, true>  $spoken
     */
    private static function fieldsSpoken(mixed $fields, array $spoken): mixed
    {
        if (! is_array($fields)) {
            return $fields;
        }

        return array_filter(
            $fields,
            fn (mixed $type, string|int $name) => ! self::isOptional($type) || isset($spoken[(string) $name]),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * The names of the types' optional fields that some exchange holds, each exchange read on its own.
     *
     * @param  array<string, mixed>  $types
     * @param  list<CutExchange>  $exchanges
     * @return array<string, true>
     */
    private static function optionalNamesSpoken(array $types, array $exchanges): array
    {
        $optional = array_merge(...array_map(
            fn (array $fields) => array_map('strval', array_keys(array_filter($fields, self::isOptional(...)))),
            array_values(array_filter($types, is_array(...))),
        ));
        $spoken = [];

        foreach ($exchanges as $exchange) {
            $text = $exchange->text();
            $heard = array_filter($optional, fn (string $name) => str_contains($text, '"'.$name.'"'));
            $spoken = [...$spoken, ...array_fill_keys($heard, true)];
        }

        return $spoken;
    }

    private static function isOptional(mixed $type): bool
    {
        return is_string($type) && str_ends_with($type, '?');
    }

    /**
     * One section of the protocol joined with the same section of each later protocol version it declares.
     *
     * @param  array<string, mixed>  $protocol
     * @return array<string, mixed>
     */
    private static function merged(array $protocol, string $section): array
    {
        $merged = (array) $protocol[$section];

        foreach ((array) ($protocol['protocols'] ?? []) as $version) {
            $merged = [
                ...$merged,
                ...(array) ($version[$section] ?? []),
            ];
        }

        return $merged;
    }

    /**
     * The names of the calls whose path one of the exchanges asked.
     *
     * @param  list<CutExchange>  $exchanges
     * @param  array<string, mixed>  $calls
     * @return list<string>
     */
    private static function callsUsed(array $exchanges, array $calls): array
    {
        $paths = [];

        foreach ($exchanges as $exchange) {
            foreach ($exchange->events as $event) {
                if ($event->call !== null) {
                    $paths[$event->call->path] = true;
                }
            }
        }

        return array_values(array_filter(array_keys($calls), fn (string $name) => array_any(
            array_keys($paths),
            fn (string $path) => preg_match(self::pathPattern((string) ($calls[$name]['path'] ?? '')), $path) === 1,
        )));
    }

    /**
     * The names of the instructions any body of the exchanges names as its type.
     *
     * @param  list<CutExchange>  $exchanges
     * @param  array<string, mixed>  $instructions
     * @return list<string>
     */
    private static function instructionsUsed(array $exchanges, array $instructions): array
    {
        $bodies = '';

        foreach ($exchanges as $exchange) {
            foreach ($exchange->events as $event) {
                if ($event->call !== null) {
                    $bodies .= $event->call->body;
                }
            }
        }

        return array_values(array_filter(
            array_keys($instructions),
            fn (string $name) => str_contains($bodies, "\"type\":\"{$name}\""),
        ));
    }

    /**
     * Every type and enum the used parts name, followed through the types that name others.
     *
     * @param  array<string, mixed>  $used
     * @param  array<string, mixed>  $types
     * @param  array<string, mixed>  $enums
     * @return list<string>
     */
    private static function reached(array $used, array $types, array $enums): array
    {
        $known = [
            ...array_keys($types),
            ...array_keys($enums),
        ];

        $reached = [];
        $pending = self::namesIn($used, $known);

        while ($pending !== []) {
            $name = array_shift($pending);

            if (isset($reached[$name])) {
                continue;
            }

            $reached[$name] = true;
            array_push($pending, ...self::namesIn($types[$name] ?? [], $known));
        }

        return array_keys($reached);
    }

    /**
     * The known names a definition mentions in its values, wherever it nests them.
     *
     * @param  list<string>  $known
     * @return list<string>
     */
    private static function namesIn(mixed $definition, array $known): array
    {
        $names = [];

        // A type is written as a name, a list of one, a choice with null or an optional one: list<plan_file>?.
        array_walk_recursive($definition, function (mixed $value) use ($known, &$names): void {
            if (is_string($value) && preg_match_all('/[a-z][a-z0-9_]*/', $value, $words) > 0) {
                array_push($names, ...array_intersect($words[0], $known));
            }
        });

        return $names;
    }

    /**
     * A call's path as a pattern, each {placeholder} standing for one path part.
     */
    private static function pathPattern(string $path): string
    {
        return '#^'.preg_replace('#\\\\\{[^}]+\\\\\}#', '[^/]+', preg_quote($path, '#')).'$#';
    }
}
