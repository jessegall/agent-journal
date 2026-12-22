<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EagerPageValueReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every page prop whose type names no lazy, a plain text or number too: a partial reload that leaves such a prop out still
 * works out its value. Spatie's plain Lazy counts as eager, as the page's Resolver reads it at once.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class EagerPageValueScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'eager-page-values-5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (EagerPageValueReader::eagerValuesOf($class) as $value) {
                $results[] = [
                    'line' => $value->getStartLine(),
                    'fault' => self::faultOf($value->type),
                ];
            }
        }

        return $results;
    }

    /**
     * @param  Node|null  $type
     * @return string
     */
    private static function faultOf(Node|null $type = null): string
    {
        if (in_array('Lazy', EagerPageValueReader::membersOf($type), true)) {
            return 'typed Lazy, which the page reads at once: type it ClosureLazy or an Inertia prop';
        }

        return 'is read at once: type it ClosureLazy or an Inertia prop';
    }

    // ----------[ Tests ]----------

    /**
     * Every page prop is lazy (ClosureLazy or an Inertia prop type), so a partial reload never works out a prop it does not
     * send. What a prop holds may be plain.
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
                    new FixtureCase('a plain object lazy list text number and option and a promoted value are listed', [
                        'tests/Fixtures/LazyPageObjects',
                        'tests/Fixtures/LazyPageObjects/NotePage.php',
                    ], [
                        [
                            'line' => 53,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 54,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 19,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 23,
                            'fault' => 'typed Lazy, which the page reads at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 27,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 36,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 38,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                        [
                            'line' => 41,
                            'fault' => 'is read at once: type it ClosureLazy or an Inertia prop',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_page_value_is_lazy(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults(
                    $this->faultsIn($folders),
                    'Give each value worked out in a get hook its lazy type with php tools/refactor lazy-page-values --apply:',
                );
            }

            public function test_every_kind_of_plain_value_is_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/LazyPageObjects')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                sort($locations);

                $this->assertSame([
                    'tests/Fixtures/LazyPageObjects/NotePage.php:19',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:23',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:27',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:36',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:38',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:41',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:53',
                    'tests/Fixtures/LazyPageObjects/NotePage.php:54',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    EagerPageValueScan::class,
                    $folders,
                ) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
