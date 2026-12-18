<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\GuessedStatusReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A status, label or state a page shows comes from one fact its owning domain records, which the page reads: never a
 * yes-or-no that a resolver, reader or page object joins with && or || from two or more sources (APIs, stores,
 * readers) to choose it. Each fault is "line<TAB>Class::method joins <sources>" or
 * "line<TAB>Class::method $local joins <sources>".
 *
 * @extends CodeValidator<string>
 */
final readonly class GuessedStatusValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'guessed-statuses:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app/Http'),
            ...self::domainFolders('src/Http'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (GuessedStatusReader::statusesIn($class) as $status) {
                $sources = implode(', ', $status->sources);

                $faults[] = "{$status->place->getStartLine()}\t{$class->name}::{$status->name} joins {$sources}";
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A status the page shows is one fact its owning domain records, never a guess joined from several sources: '
            .'record the fact in the domain that owns it, give it through that domain\'s API, and read that one fact here.';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a method and a local that join two sources to choose a label are found; one fact read, a filter, a source with a given value and a value only handed on are not',
                        [
                            'tests/Fixtures/GuessedStatuses',
                        ],
                        [
                            "91\tLampBarResolver::isGlowing joins lamps, power",
                            "34\tLampBarResolver::shortLabel \$isHidden joins lamps, shades",
                        ],
                    ),
                ];
            }
        };
    }
}
