<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Steps;

use App\Engine\Options\Option;
use Override;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorStep;

/**
 * Writes relation methods and traits into models: each method at the end of the model's relations section, opening one
 * before its internals or scopes when it has none, each trait among the traits the class uses, with the imports they
 * need.
 */
final readonly class ModelRelationWriter implements RefactorStep
{
    /**
     * The divider that opens a model's relations.
     */
    private const string RELATIONS_DIVIDER = '    // ----------[ Relations ]----------';

    /**
     * The sections that come after the relations in a model, by the model section rule.
     */
    private const array LATER_DIVIDERS = [
        '    // ----------[ Asserts ]----------',
        '    // ----------[ Internals ]----------',
        '    // ----------[ Scopes ]----------',
    ];

    /**
     * @param  array<string, list<string>>  $methods  the text of each method to write, by the path of its model
     * @param  array<string, list<string>>  $imports  the classes each model's new code names, by its path
     * @param  array<string, list<string>>  $traits  the traits to use, by the path of the model
     */
    public function __construct(private array $methods, private array $imports, private array $traits) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function __invoke(CodebaseTree $tree): void
    {
        $paths = array_unique([...array_keys($this->methods), ...array_keys($this->traits)]);

        foreach ($paths as $path) {
            $read = $tree->codeOf($path);

            if ($read->isEmpty()) {
                continue;
            }

            $file = $tree->textFile($path);
            $code = $this->withMethods($read->get(), $this->methods[$path] ?? []);
            $code = self::withTraits($code, $this->traits[$path] ?? []);

            $names = [
                ...$this->imports[$path] ?? [],
                ...$this->traits[$path] ?? [],
            ];

            foreach ($names as $class) {
                $code = self::withImport($code, $class);
            }

            $file->rewriteText($code);
        }
    }

    /**
     * The code with the methods written at the end of its relations section.
     *
     * @param  string  $code
     * @param  list<string>  $methods
     * @return string
     */
    private function withMethods(string $code, array $methods): string
    {
        if ($methods === []) {
            return $code;
        }

        $text = implode("\n", $methods);
        $at = self::insertionPoint($code);
        $opensSection = ! str_contains($code, self::RELATIONS_DIVIDER);
        $content = $opensSection ? self::RELATIONS_DIVIDER."\n\n{$text}" : $text;
        // At the class's closing brace the block follows a method; before a section it is followed by one.
        $isClassEnd = substr($code, $at, 2) === "}\n";
        $block = $isClassEnd ? "\n{$content}" : "{$content}\n";

        return substr($code, 0, $at).$block.substr($code, $at);
    }

    /**
     * Where the methods go: before the section after the relations, or before the class's closing brace.
     */
    private static function insertionPoint(string $code): int
    {
        $relations = strpos($code, self::RELATIONS_DIVIDER);
        $from = $relations === false ? 0 : $relations + strlen(self::RELATIONS_DIVIDER);
        $next = strpos($code, '    // ----------[', $from + 1);

        if ($relations === false) {
            $later = array_filter(array_map(strpos($code, ?), self::LATER_DIVIDERS));
            $next = $later === [] ? false : min($later);
        }

        if ($next === false) {
            return (int) strrpos($code, "}\n");
        }

        return $next;
    }

    /**
     * The code with each trait used by the class, in the order of the traits it already uses.
     *
     * @param  string  $code
     * @param  list<string>  $traits
     * @return string
     */
    private static function withTraits(string $code, array $traits): string
    {
        if ($traits === []) {
            return $code;
        }

        $classStart = (int) strpos($code, "\n{\n", (int) strpos($code, "\nfinal class ")) + 3;
        $uses = [];

        preg_match('/\G(?:    use [A-Za-z\\\\]+;\n)+/', $code, $found, 0, $classStart);

        $block = Option::fromArraysValue($found, 0);

        foreach ($block as $existing) {
            foreach (explode("\n", trim($existing)) as $line) {
                $uses[] = trim($line);
            }
        }

        foreach ($traits as $trait) {
            $uses[] = 'use '.ClassNameText::shortName($trait).';';
        }

        $uses = array_values(array_unique(array_filter($uses)));

        sort($uses);

        $lines = implode("\n", array_map(static fn (string $use): string => "    {$use}", $uses))."\n";
        $blockLength = $block->map(strlen(...))->getOrElse(0);

        $pieces = [
            substr($code, 0, $classStart),
            $lines,
        ];

        if ($block->isEmpty()) {
            $pieces[] = "\n";
        }

        $pieces[] = substr($code, $classStart + $blockLength);

        return implode($pieces);
    }

    /**
     * The code with an import of the class among its imports in order, unless it imports it already or shares its
     * namespace.
     */
    private static function withImport(string $code, string $class): string
    {
        $line = "use {$class};";
        $isNeighbour = str_contains($code, 'namespace '.ClassNameText::namespaceOf($class).';');

        if ($isNeighbour || str_contains($code, "\n{$line}\n")) {
            return $code;
        }

        preg_match_all('/^use ([^;]+);$/m', $code, $imports, PREG_OFFSET_CAPTURE);

        $at = (int) strpos($code, ";\n", (int) strpos($code, 'namespace ')) + 2;

        foreach ($imports[0] as $index => [$import, $offset]) {
            $at = $offset + strlen($import) + 1;

            if (strcasecmp($imports[1][$index][0], $class) > 0) {
                $at = $offset;

                break;
            }
        }

        return substr($code, 0, $at).$line."\n".substr($code, $at);
    }
}
