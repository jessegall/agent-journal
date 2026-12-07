<?php

declare(strict_types=1);

namespace Tools\Refactoring;

use JsonException;
use RuntimeException;

/**
 * Adds the types PHPStan read from a condition's unchanged source to its editable plan entry.
 *
 * @phpstan-type Question array{file: string, line: int, start: int, condition: string, name: string, negated: bool, review: string, argumentTypes?: array<string, string>}
 */
final readonly class IfQuestionTypePlan
{
    /**
     * @param  array<string, array<string, list<array<string, string>>>>  $types
     */
    private function __construct(private array $types) {}

    /**
     * @throws JsonException When either file is not valid JSON.
     */
    public static function read(string $previousPlan, string $observations): self
    {
        $text = file_get_contents($previousPlan);
        $lines = file($observations, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($text === false || $lines === false) {
            throw new RuntimeException('The previous plan and the type observations must be readable.');
        }

        $conditions = [];

        foreach (json_decode($text, true, flags: JSON_THROW_ON_ERROR) as $entry) {
            $path = realpath($entry['file']);

            if ($path !== false) {
                $conditions[$path][$entry['start']] = $entry['condition'];
            }
        }

        $types = [];

        foreach ($lines as $line) {
            $observation = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $path = $observation['file'];
            $condition = $conditions[$path][$observation['start']] ?? null;

            if ($condition === null) {
                continue;
            }

            $parameters = self::nativeTypes($observation['types']);

            if ($parameters !== null) {
                $types[$path][$condition][] = $parameters;
            }
        }

        return new self($types);
    }

    /**
     * @param  list<Question>  $entries
     * @return list<Question>
     */
    public function attach(array $entries): array
    {
        foreach ($entries as &$entry) {
            $path = realpath($entry['file']);
            $readings = $this->types[$path][$entry['condition']] ?? [];
            $parameters = $readings[0] ?? null;

            if ($parameters === null || ! array_all($readings, static fn (array $types) => $types === $parameters)) {
                continue;
            }

            $entry['argumentTypes'] = $parameters;

            if (str_starts_with($entry['review'], 'Extract by hand')) {
                $entry['review'] = 'Confirm the inferred parameter types and that the question can move.';
            }
        }

        return $entries;
    }

    /**
     * @param  array<string, string>  $descriptions
     * @return array<string, string>|null
     */
    private static function nativeTypes(array $descriptions): array|null
    {
        $parameters = [];

        foreach ($descriptions as $parameter => $description) {
            [$native, , $classes] = \nativeTypeOf($description);

            if ($native === '' || in_array($native, ['never', 'void'], true)) {
                return null;
            }

            foreach ($classes as $class) {
                $name = \shortName($class);
                $token = '/(?<![A-Za-z0-9_\\\\])'.preg_quote($name, '/').'(?![A-Za-z0-9_\\\\])/';
                $native = (string) preg_replace_callback($token, static fn () => '\\'.ltrim($class, '\\'), $native);
            }

            $parameters[$parameter] = $native;
        }

        return $parameters;
    }
}
