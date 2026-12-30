<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ExtensionPlace;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A name in an extension that shortens one of the extension's own words, such as Org for Organization. The words are
 * those of its namespace and of the folders of its domains.
 *
 * @extends CodeValidator<string>
 */
final readonly class ExtensionShorteningValidator extends CodeValidator
{
    /**
     * The fewest letters a shortening has, and the fewest it leaves off: a plural or a single ending is no shortening.
     */
    private const int LEAST_LETTERS = 3;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if (str_starts_with($relative, 'app/') || str_starts_with($relative, 'domain/')) {
            return [];
        }

        $faults = [];
        $owned = [];
        $place = ExtensionPlace::of($file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $steps = explode('\\', $class->namespacedName?->toString() ?? '');

            if (! in_array($steps[0], ['App', 'Tests'], true)) {
                $own = $steps[0] === 'Domain' ? array_slice($steps, 1, 1) : self::ownStepsOf($steps, $place);
                $owned = [...$owned, ...self::wordsOf(implode(' ', $own))];
            }
        }

        if ($owned === []) {
            return [];
        }

        foreach (self::namesIn($file) as [$name, $line]) {
            foreach (self::wordsOf($name) as $word) {
                $full = array_find($owned, static fn (string $own): bool => self::shortens($word, $own));

                if ($full !== null) {
                    $faults[] = "{$relative}:{$line}\t{$name} shortens {$full} to {$word}";
                }
            }
        }

        return array_values(array_unique($faults));
    }

    /**
     * The parts of a class of an extension of several domains that name it: its root and its domain.
     *
     * @param  list<string>  $steps
     * @param  Option<ExtensionPlace>  $place
     * @return list<string>
     */
    private static function ownStepsOf(array $steps, Option $place): array
    {
        foreach ($place as $found) {
            $below = $found->namespace->partsBelow(implode('\\', $steps));

            return array_slice($steps, 0, count($steps) - count($below) + 1);
        }

        return array_slice($steps, 0, 2);
    }

    /**
     * Each name the file gives, with its line.
     *
     * @param  ParsedFile  $file
     * @return list<array{string, int}>
     */
    private static function namesIn(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $names[] = [$class->name?->toString() ?? '', $class->getStartLine()];
        }

        foreach (NodeIndex::findInstanceOf($file->statements, ClassMethod::class) as $method) {
            $names[] = [$method->name->toString(), $method->getStartLine()];
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Property::class) as $property) {
            foreach ($property->props as $item) {
                $names[] = [$item->name->toString(), $item->getStartLine()];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $names[] = [$variable->name, $variable->getStartLine()];
            }
        }

        return $names;
    }

    /**
     * The words of a name in lower case.
     *
     * @param  string  $name
     * @return list<string>
     */
    private static function wordsOf(string $name): array
    {
        return array_values(array_filter(explode(' ', str_replace('_', ' ', Str::snake($name, ' ')))));
    }

    /**
     * Whether the word is a cut-off form of the own word.
     */
    private static function shortens(string $word, string $own): bool
    {
        return strlen($word) >= self::LEAST_LETTERS && str_starts_with($own, $word)
            && strlen($own) - strlen($word) >= self::LEAST_LETTERS;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A name in an extension shortens one of its own words: write the word in full.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'names that write the words of the extension in full are left alone',
                        ['tests/Fixtures/ExtensionShortening/Good'],
                        [],
                    ),
                    new FixtureCase(
                        'a name that cuts a word of the extension short is found',
                        ['tests/Fixtures/ExtensionShortening/Bad'],
                        ['tests/Fixtures/ExtensionShortening/Bad/OrgChart.php:7	OrgChart shortens organization to org'],
                    ),
                ];
            }
        };
    }
}
