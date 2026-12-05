<?php

declare(strict_types=1);

namespace Tests\Architecture\Support\EntryPoints;

use App\Support\Reflection\Reflector;

/**
 * What the entries read from the code and the entries the tests name disagree on: a test away from where its entry's
 * tests belong, and an entry no test names.
 */
final readonly class EntryTestResults
{
    /**
     * @param  list<EntryPoint>  $entries
     * @param  list<NamedEntry>  $named
     * @param  list<string>  $testFiles  every judged test file, by its path from the project root
     */
    public function __construct(private array $entries, private array $named, private array $testFiles) {}

    /**
     * Each test that sits away from the place its entry's tests belong, with the place to move it to.
     *
     * @return list<EntryTestFault>
     */
    public function misplaced(): array
    {
        $misplaced = [];

        foreach ($this->named as $named) {
            foreach (array_filter($this->entries, $named->isFor(...)) as $entry) {
                if (! $entry->isTestLocation($named->file)) {
                    $message = "{$named->file} tests the {$named->type->value} {$named->name}: move it to {$entry->testLocation}.";
                    $misplaced[] = new EntryTestFault(EntryFault::Misplaced, $named->name, $message);
                }
            }
        }

        return $misplaced;
    }

    /**
     * Each entry no test names, with what to write: the test file of a command, state or middleware, or the attribute
     * its test at the right path lacks; the generator's line for a route method or MCP tool; the attribute and folder
     * of a hook moment or read.
     *
     * @return list<EntryTestFault>
     */
    public function untested(): array
    {
        $untested = array_filter($this->entries, fn (EntryPoint $entry) => ! $this->isNamed($entry));

        return array_values(array_map($this->gapOf(...), $untested));
    }

    /**
     * Each entry more than one test class names, with every file that names it; a class naming several methods of one
     * route or several moments counts once.
     *
     * @return list<EntryTestFault>
     */
    public function doubles(): array
    {
        $files = [];
        $types = [];

        foreach ($this->named as $named) {
            if ($named->type->hasOneTestClass()) {
                $files[$named->name][$named->testClass] = $named->file;
                $types[$named->name] = $named->type;
            }
        }

        $doubles = array_filter($files, fn (array $byClass) => count($byClass) > 1);

        return array_map(
            fn (string $name, array $byClass) => self::namedTwice($types[$name], $name, $byClass),
            array_keys($doubles),
            $doubles,
        );
    }

    /**
     * @param  array<string, string>  $byClass
     */
    private static function namedTwice(EntryType $type, string $name, array $byClass): EntryTestFault
    {
        $files = implode(', ', $byClass);
        $message = "The {$type->value} {$name} is named by more than one test class, in {$files}: keep one.";

        return new EntryTestFault(EntryFault::NamedTwice, $name, $message);
    }

    private function gapOf(EntryPoint $entry): EntryTestFault
    {
        $hasItsFile = in_array($entry->testLocation, $this->testFiles, true);
        $isFileOfOneClass = in_array($entry->type, [EntryType::Command, EntryType::State, EntryType::Middleware], true);
        $fault = $hasItsFile && $isFileOfOneClass ? EntryFault::WithoutAttribute : EntryFault::Untested;

        return new EntryTestFault($fault, $entry->name, $this->gapMessageOf($entry, $hasItsFile));
    }

    private function gapMessageOf(EntryPoint $entry, bool $hasItsFile): string
    {
        $type = $entry->type->value;
        $attribute = Reflector::of($entry->type->attribute())->shortName();

        return match ($entry->type) {
            EntryType::Command, EntryType::State, EntryType::Middleware => $hasItsFile
                ? "{$entry->testLocation} tests the {$type} {$entry->name} without #[{$attribute}]: add it."
                : "The {$type} {$entry->name} has no test: write it at {$entry->testLocation} with #[{$attribute}].",
            EntryType::Route, EntryType::McpTool => "The {$type} {$entry->name} has no test: write it with "
                .'php tests/bin/entry-tests.php --write.',
            EntryType::Hook => "The {$type} {$entry->name} has no test: name it with #[{$attribute}] in a test under {$entry->testLocation}.",
            EntryType::Read => "The read {$entry->name} has no test: write one with #[{$attribute}] at "
                ."{$entry->testLocation}/".class_basename($entry->name).'Test.php.',
        };
    }

    private function isNamed(EntryPoint $entry): bool
    {
        return array_filter($this->named, fn (NamedEntry $named) => $named->isFor($entry)) !== [];
    }
}
