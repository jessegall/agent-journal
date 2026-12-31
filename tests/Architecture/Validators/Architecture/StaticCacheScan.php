<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Stmt\Static_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The places that keep state in static memory, which a long-running worker carries from one request and user to the
 * next: a static variable inside a function, and a static property written after its declaration. Constants and a
 * static property only declared with its value are left alone.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class StaticCacheScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'static-cache-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Static_::class) as $static) {
            $results[] = [
                'line' => $static->getStartLine(),
                'fault' => 'a static variable in a function: keep it in a scoped binding',
            ];
        }

        foreach (NodeIndex::findOfTypes(
            $file->statements,
            [
                Node\Expr\Assign::class,
                Node\Expr\AssignOp::class,
                Node\Expr\AssignRef::class,
                Node\Expr\PreInc::class,
                Node\Expr\PreDec::class,
                Node\Expr\PostInc::class,
                Node\Expr\PostDec::class,
            ],
            self::writesStaticProperty(...),
        ) as $write) {
            $results[] = [
                'line' => $write->getStartLine(),
                'fault' => 'a static property written: keep the value in a scoped binding',
            ];
        }

        return $results;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function writesStaticProperty(Node $node): bool
    {
        $target = match (true) {
            $node instanceof Assign, $node instanceof AssignOp, $node instanceof AssignRef => $node->var,
            $node instanceof PreInc, $node instanceof PreDec, $node instanceof PostInc, $node instanceof PostDec => $node->var,
            default => null,
        };

        return $target !== null && self::isStaticProperty($target);
    }

    /**
     * A static property, or an entry of one: self::$cache and self::$cache[$key] both write it.
     */
    private static function isStaticProperty(Expr $target): bool
    {
        while ($target instanceof ArrayDimFetch) {
            $target = $target->var;
        }

        return $target instanceof StaticPropertyFetch;
    }

    // ----------[ Tests ]----------

    /**
     * Nothing is cached in static memory, which a long-running Octane worker carries from one request and user to the
     * next: no static variable in a function and no static property written after its declaration.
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
                    new FixtureCase('nothing of the project keeps state in static memory', ['tests/Fixtures/StaticCache'], [
                        [
                            'line' => 23,
                            'fault' => 'a static variable in a function: keep it in a scoped binding',
                        ],
                        [
                            'line' => 25,
                            'fault' => 'a static property written: keep the value in a scoped binding',
                        ],
                        [
                            'line' => 27,
                            'fault' => 'a static property written: keep the value in a scoped binding',
                        ],
                    ]),
                    new FixtureCase('a static variable and each static property write are listed and a constant is not', ['tests/Fixtures/StaticCache'], [
                        [
                            'line' => 23,
                            'fault' => 'a static variable in a function: keep it in a scoped binding',
                        ],
                        [
                            'line' => 25,
                            'fault' => 'a static property written: keep the value in a scoped binding',
                        ],
                        [
                            'line' => 27,
                            'fault' => 'a static property written: keep the value in a scoped binding',
                        ],
                    ]),
                ];
            }

            private const string FIXTURE = 'tests/Fixtures/StaticCache';

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_nothing_of_the_project_keeps_state_in_static_memory(): void
            {
                $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
            }

            public function test_a_static_variable_and_each_static_property_write_are_listed_and_a_constant_is_not(): void
            {
                preg_match_all('#StaticCache/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

                $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);

                $this->assertSame(
                    ['ReportBookcase:23', 'ReportBookcase:25', 'ReportBookcase:27'],
                    $actual,
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(
                    StaticCacheScan::class,
                    $folders,
                ) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
