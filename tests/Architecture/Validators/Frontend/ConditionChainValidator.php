<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a chain of three or more conditions in a template, which is one choice between named cases.
 *
 * @extends CodeValidator<string>
 */
final readonly class ConditionChainValidator extends CodeValidator
{
    /**
     * The most conditions a chain has, its last branch without one left out.
     */
    private const int CONDITION_LIMIT = 2;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'condition-chains:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/VueElement.php'),
            base_path('tests/Architecture/Support/VueTemplateReader.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $findings = [];

        foreach (VueTemplateReader::templateOf($file->code)?->withDescendants() ?? [] as $parent) {
            foreach (self::chainsIn($parent) as $line => $conditions) {
                if ($conditions > self::CONDITION_LIMIT) {
                    $findings[] = "{$path}:{$line}: {$conditions} conditions";
                }
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Work out in a computed value which case it is, by name, and draw each case in a slot of SwitchCase.';
    }

    /**
     * How many conditions each chain directly in the element has, by the line it starts on.
     *
     * @param  VueElement  $parent
     * @return array<int, int>
     */
    private static function chainsIn(VueElement $parent): array
    {
        $chains = [];
        $start = 0;

        foreach ($parent->elements() as $element) {
            if ($element->attribute('v-if') !== null) {
                $start = $element->line;

                $chains[$start] = 1;
            }

            if ($element->attribute('v-else-if') !== null) {
                $chains[$start] = ($chains[$start] ?? 0) + 1;
            }
        }

        return $chains;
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
                        'three conditions after each other are found, two with a last branch are fine',
                        [
                            'tests/Fixtures/ConditionChains/NoteState.vue',
                        ],
                        [
                            'tests/Fixtures/ConditionChains/NoteState.vue:17: 3 conditions',
                        ],
                    ),
                ];
            }
        };
    }
}
