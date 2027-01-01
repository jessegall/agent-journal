<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * The code rules and tools that prove themselves in an affected run. They count among the tests it takes.
 */
final readonly class ChangedProofs
{
    /**
     * The most proofs a run takes: half of its tests, so the tests of the changed code keep the other half.
     */
    public const int MOST = 25;

    /**
     * The files every rule or tool uses.
     */
    private const string SHARED = <<<'REGEX'
        ~^(?:
            tests/Architecture/(?:Engine|Support)/
            | tests/Support/ScanCache/
            | tests/Fixtures/
            | tools/refactoring/PHP/(?:Support|Steps)/
        )~x
        REGEX;

    /**
     * @param  list<string>  $names  the rules and tools, by the name of their set of data
     */
    private function __construct(public array $names) {}

    /**
     * Each changed rule and tool. A change in what they share adds others, spread over the whole list.
     *
     * @param  list<string>  $files  paths relative to the project root
     * @return self
     */
    public static function of(array $files): self
    {
        $names = [...self::changedRules($files), ...self::changedTools($files)];

        if (preg_grep(self::SHARED, $files) !== []) {
            $names = [...$names, ...array_diff(self::spreadOverAll(), $names)];
        }

        return new self(array_slice($names, 0, self::MOST));
    }

    /**
     * How many proofs the run takes.
     */
    public function count(): int
    {
        return count($this->names);
    }

    /**
     * The part of a PHPUnit name filter that selects these proofs; empty without any.
     */
    public function filterPart(): string
    {
        return $this->names === [] ? '' : '|proves_itself.*"('.implode('|', $this->names).')"';
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function changedRules(array $files): array
    {
        $changed = preg_filter('~^tests/Architecture/Validators/.*/(\w+)\.php$~', '$1', $files);
        $registered = array_map(class_basename(...), CodeValidatorRegistry::validators());

        return array_values(array_intersect($changed, $registered));
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function changedTools(array $files): array
    {
        $classes = preg_filter('~^tools/refactoring/PHP/Tools/.*/(\w+)\.php$~', '$1', $files);

        return array_keys(array_filter(
            RefactorToolRegistry::ALL,
            static fn (string $tool): bool => in_array(class_basename($tool), $classes, true),
        ));
    }

    /**
     * As many rules and tools as a run takes, at even distances in the list of all.
     *
     * @return list<string>
     */
    private static function spreadOverAll(): array
    {
        $all = [
            ...array_map(class_basename(...), CodeValidatorRegistry::validators()),
            ...array_keys(RefactorToolRegistry::ALL),
        ];

        $groups = array_chunk($all, intdiv(count($all), self::MOST) + 1);

        return array_map(static fn (array $group): string => $group[0], $groups);
    }
}
