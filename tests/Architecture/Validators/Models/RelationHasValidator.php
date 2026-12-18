<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\RelationFindReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\RelationHasWriter;

/**
 * Finds a generated find read of a relation whose Option is only asked whether it holds a record, where the relation
 * API writes a has read of its own. Each fault is "file:line<TAB>fault".
 *
 * @extends CodeValidator<array{type: string, name: string, location: string}>
 */
final readonly class RelationHasValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'relation-has-reads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/RelationFindReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(substr($file->path, strlen(base_path())), '/');
        $facts = [];

        foreach (RelationFindReader::generatedNamesIn($file->statements) as $name) {
            $facts[] = [
                'type' => 'generated',
                'name' => $name,
                'location' => $relative,
            ];
        }

        foreach (RelationFindReader::declaredFindsIn($file->statements) as $name) {
            $facts[] = [
                'type' => 'declared',
                'name' => $name,
                'location' => $relative,
            ];
        }

        foreach (RelationFindReader::replaceableFindsIn($file->statements) as $find) {
            $facts[] = [
                'type' => 'replaceable',
                'name' => RelationFindReader::nameOf($find),
                'location' => "{$relative}:{$find->getStartLine()}",
            ];
        }

        return $facts;
    }

    /**
     * @param  array<string, list<array{type: string, name: string, location: string}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $names = [
            'generated' => [],
            'declared' => [],
            'replaceable' => [],
        ];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $names[$fact['type']][$fact['location']][] = $fact['name'];
        }

        $generated = array_merge([], ...array_values($names['generated']));
        $declared = array_merge([], ...array_values($names['declared']));
        $faults = [];

        foreach ($names['replaceable'] as $location => $finds) {
            foreach ($finds as $find) {
                $has = RelationFindReader::hasNameOf($find);

                if (in_array($has, $generated, true) && ! in_array($find, $declared, true)) {
                    $faults[] = "{$location}\t{$find}() read only to ask {$has}()";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Ask a relation whether it has a record with its has read, such as hasPreparingOperation(), never by finding '
            .'the record and asking the Option: php tools/refactor relation-has-reads --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new RelationHasWriter();
    }

    // ----------[ Tests ]----------

    /**
     * A find read that is only asked whether it holds a record is found; one whose record is used is not.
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
                        'a find read only asked whether it holds a record is found, one whose record is used or that has no has read is not',
                        [
                            'tests/Fixtures/RelationHasReads',
                        ],
                        [
                            "tests/Fixtures/RelationHasReads/Shelf.php:19\tfindLentBook() read only to ask hasLentBook()",
                            "tests/Fixtures/RelationHasReads/Shelf.php:25\tfindLentBook() read only to ask hasLentBook()",
                        ],
                    ),
                ];
            }
        };
    }
}
