<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\ModelSectionReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\ModelSectionSorter;

/**
 * An Eloquent model's methods sit in marked sections in a fixed order, each holding one kind of method. Per file it
 * gives the faults of each model's sections, the row builders only one constructor calls, and how often each
 * Class::method( is written; across files it names a builder only when nothing outside the model calls it.
 *
 * @extends CodeValidator<list<mixed>>
 */
final readonly class ModelSectionValidator extends CodeValidator
{
    /**
     * The static call.
     */
    private const string STATIC_CALL = '/\b([A-Z]\w*)::([a-z]\w*)\(/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'model-sections:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        $counts = $this->callCounts($file->code);

        if ($counts !== []) {
            $facts[] = [
                'calls',
                $counts,
            ];
        }

        foreach (ModelClassReader::in($file) as $model) {
            foreach (ModelSectionReader::faultsOf($file->code, $model) as $fault) {
                [$line, $text] = explode("\t", $fault, 2);

                $facts[] = [
                    'fault',
                    (int) $line,
                    $text,
                ];
            }

            $name = $model->name?->toString() ?? '';

            $writers = ModelSectionReader::publicWritersOf($file->code, $model);

            if ($writers !== []) {
                $facts[] = [
                    'writers',
                    $writers,
                ];
            }

            foreach (ModelSectionReader::mutationsWritingNothingOf($file->code, $model) as [$line, $method, $calls]) {
                $facts[] = [
                    'mutation',
                    $line,
                    $method,
                    $calls,
                ];
            }

            foreach (ModelSectionReader::builderCandidates($file->code, $model) as [$line, $builder, $constructor]) {
                $facts[] = [
                    'builder',
                    $line,
                    $name,
                    $builder,
                    $constructor,
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Sort the model methods into their sections: php tools/refactor model-sections --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ModelSectionSorter();
    }

    /**
     * The faults of the models' sections as "file:line<TAB>fault", from each file's facts.
     *
     * @param  array<string, list<list<mixed>>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $counts = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'calls') {
                    foreach ($fact[1] as $call => $count) {
                        $counts[$call] = ($counts[$call] ?? 0) + $count;
                    }
                }
            }
        }

        $faults = [];
        $writers = self::writerNamesOf($factsByFile);

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as $fact) {
                $fault = match ($fact[0]) {
                    'fault' => $fact[2],
                    'builder' => self::builderFault($fact, $counts),
                    'mutation' => self::mutationFault($fact, $writers),
                    default => null,
                };

                if ($fault !== null) {
                    $faults[] = "{$file}:{$fact[1]}\t{$fault}";
                }
            }
        }

        return $faults;
    }

    /**
     * The names of every model method that writes a record or raises an event, across every model, so a mutation that
     * calls one counts as writing.
     *
     * @param  array<string, list<list<mixed>>>  $factsByFile
     * @return array<string, true>
     */
    private static function writerNamesOf(array $factsByFile): array
    {
        $writers = [];
        $mutations = [];

        foreach ($factsByFile as $facts) {
            foreach ($facts as $fact) {
                if ($fact[0] === 'writers') {
                    $writers += array_fill_keys($fact[1], true);
                }

                if ($fact[0] === 'mutation') {
                    $mutations[] = $fact;
                }
            }
        }

        do {
            $found = count($writers);

            foreach ($mutations as [, , $name, $calls]) {
                if (array_any($calls, static fn (string $call): bool => isset($writers[$call]))) {
                    $writers[$name] = true;
                }
            }
        } while (count($writers) > $found);

        return $writers;
    }

    /**
     * The fault of a mutation that writes nothing and calls no method that writes, or none.
     *
     * @param  list<mixed>  $mutation
     * @param  array<string, true>  $writers
     * @return string|null
     */
    private static function mutationFault(array $mutation, array $writers): string|null
    {
        [, , $name, $calls] = $mutation;

        if (isset($writers[$name]) || array_any($calls, static fn (string $call): bool => isset($writers[$call]))) {
            return null;
        }

        return "method {$name} saves nothing and raises nothing: a mutation saves its record or raises its event";
    }

    /**
     * The fault of a builder only one constructor of its model calls, or none when something outside calls it.
     *
     * @param  list<mixed>  $builder
     * @param  array<string, int>  $counts
     * @return string|null
     */
    private static function builderFault(array $builder, array $counts): string|null
    {
        [, , $model, $name, $constructor] = $builder;

        if (($counts["{$model}::{$name}"] ?? 0) > 0) {
            return null;
        }

        return "builder {$name} serves only the constructor {$constructor}: inline it";
    }

    /**
     * How often each Class::method( is written, by "Class::method".
     *
     * @param  string  $code
     * @return array<string, int>
     */
    private function callCounts(string $code): array
    {
        self::regexMatchAll(self::STATIC_CALL, $code, $calls, PREG_SET_ORDER);

        $counts = [];

        foreach ($calls as [, $class, $method]) {
            $key = "{$class}::{$method}";

            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    // ----------[ Tests ]----------

    /**
     * An Eloquent model's methods sit in marked sections in a fixed order, each holding one type of method, with
     * constructors named create and Queries statics named by what they answer. The sections and names are in
     * tools/refactoring/naming/model-sections.md; ModelSectionValidator lists every fault and the model-sections tool sorts the methods.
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
                    new FixtureCase('an accessor outside accessors and a plain method inside it are flagged', ['tests/Fixtures/ModelSections/AccessorOutsideAccessorSection.php'], [
                        [
                            'calls',
                            [
                                'Attribute::get' => 1,
                            ],
                        ],
                        [
                            'fault',
                            17,
                            'method isDone is no accessor, so it does not belong in Accessors',
                        ],
                        [
                            'fault',
                            27,
                            'accessor progress sits in Getters, not in Accessors',
                        ],
                    ]),
                    new FixtureCase('misplaced predicates transformers and calculations are flagged', ['tests/Fixtures/ModelSections/RepliesInTheWrongSection.php'], [
                        [
                            'fault',
                            17,
                            'method label answers no yes or no, so it does not belong in Predicates',
                        ],
                        [
                            'fault',
                            24,
                            'method isOpen gives no value, so it does not belong in Getters',
                        ],
                    ]),
                    new FixtureCase('a yes-or-no answer among the mutations belongs in Predicates', ['tests/Fixtures/ModelSections/PredicateAmongMutations.php'], [
                        [
                            'fault',
                            16,
                            'method isWaiting belongs in Predicates, not in Mutations',
                        ],
                        [
                            'writers',
                            [
                                'close',
                            ],
                        ],
                        [
                            'mutation',
                            16,
                            'isWaiting',
                            [
                                'getAttribute',
                            ],
                        ],
                    ]),
                    new FixtureCase('an assert outside asserts and a plain method inside it are flagged', ['tests/Fixtures/ModelSections/AssertOutsideAssertSection.php'], [
                        [
                            'fault',
                            17,
                            'method isOpen is no assert method, so it does not belong in Asserts',
                        ],
                        [
                            'fault',
                            24,
                            'assert method assertOpen sits in Internals, not in Asserts',
                        ],
                    ]),
                    new FixtureCase('a builder one constructor uses is flagged', ['tests/Fixtures/ModelSections/ConstructorsNamedOtherwise.php'], [[
                        'builder',
                        32,
                        'ConstructorsNamedOtherwise',
                        'draft',
                        'open',
                    ]]),
                    new FixtureCase('a batch constructor that gives no ids is flagged', ['tests/Fixtures/ModelSections/BatchNamedCreate.php'], [[
                        'fault',
                        19,
                        'batch constructor create returns the ids of the rows it wrote, as an array',
                    ]]),
                    new FixtureCase('an assert judging a read and an assert after the work are flagged', ['tests/Fixtures/ModelSections/AssertThatJudgesRead.php'], [
                        [
                            'fault',
                            34,
                            'method reopen calls an assert after its work: call each assert first',
                        ],
                        [
                            'fault',
                            53,
                            'assert assertFound takes the nullable $record: an assert guards a precondition, so read the row with firstOr or findOr instead',
                        ],
                        [
                            'fault',
                            64,
                            'method ofId reads $record and then judges it for absence: read it with firstOr or findOr and the exception\'s throwing()',
                        ],
                        [
                            'mutation',
                            20,
                            'close',
                            [
                                'assertOpen',
                                'saveAndAssert',
                            ],
                        ],
                        [
                            'mutation',
                            31,
                            'reopen',
                            [
                                'assertOpen',
                            ],
                        ],
                    ]),
                    new FixtureCase('an accessor in accessors is clean', ['tests/Fixtures/ModelSections/AccessorInAccessorSection.php'], [[
                        'calls',
                        [
                            'Attribute::get' => 1,
                        ],
                    ]]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Sort them with php tools/refactor model-sections --apply: ';

            public function test_every_model_method_sits_in_a_known_section_in_order(): void
            {
                $faults = $this->projectFaults();

                $this->assertNoResults($faults, self::HOW_TO_FIX.$faults);
            }

            /**
             * The faults of the models of app and the domains, read with every call of app, the domains and the tests that are no fixtures, which
             * separate a builder only its model calls from one used outside.
             */
            private function projectFaults(): string
            {
                $facts = self::validatorFindings(ModelSectionValidator::class, [
                    'app',
                    'domain',
                    'tests/Architecture',
                    'tests/Drivers',
                    'tests/Http',
                    'tests/Install',
                    'tests/Mcp',
                ]);

                return implode("\n", ModelSectionValidator::faultsOf($facts));
            }
        };
    }
}
