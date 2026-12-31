<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Facts;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The method and static calls of a file, each with its line, the method name and, for a static call or a call on a
 * named class, the class it names.
 *
 * @extends CodeValidator<array{line: int, method: string, class: string|null}>
 */
final readonly class CallScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'calls-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return self::of($file);
    }

    /**
     * @param  ParsedFile  $file
     * @return list<array{line: int, method: string, class: string|null}>
     */
    public static function of(ParsedFile $file): array
    {
        $calls = [];

        /**
         * @var list<Expr\MethodCall|Expr\StaticCall|Expr\NullsafeMethodCall> $found
         */
        $found = NodeIndex::find(
            $file->statements,
            fn (
                Node $node,
            ) => $node instanceof Expr\MethodCall
                || $node instanceof Expr\StaticCall
                || $node instanceof Expr\NullsafeMethodCall,
        );

        foreach ($found as $call) {
            if (! $call->name instanceof Node\Identifier) {
                continue;
            }

            $class = $call instanceof Expr\StaticCall
                && $call->class instanceof Node\Name
                ? $call->class->toString()
                : null;

            $calls[] = [
                'line' => $call->getStartLine(),
                'method' => $call->name->toString(),
                'class' => $class,
            ];
        }

        return $calls;
    }

    /**
     * The calls that fake every event, each with its file and line.
     *
     * @param  array<string, list<array{line: int, method: string, class: string|null}>>  $facts
     * @return list<string>
     */
    public static function bareEventFakesIn(array $facts): array
    {
        $bare = [];

        foreach ($facts as $path => $calls) {
            $fakes = array_filter($calls, self::isEventFake(...));

            if ($fakes === []) {
                continue;
            }

            $lines = file($path) ?: [];

            foreach ($fakes as $call) {
                $written = str_replace([' ', "\t"], '', $lines[$call['line'] - 1] ?? '');

                if (str_contains($written, '::fake()')) {
                    $bare[] = CodeValidatorRegistry::relativePathOf($path).":{$call['line']}";
                }
            }
        }

        return array_values(array_unique($bare));
    }

    /**
     * Whether the call fakes events through the facade.
     *
     * @param  array{line: int, method: string, class: string|null}  $call
     */
    private static function isEventFake(array $call): bool
    {
        return $call['method'] === 'fake' && $call['class'] === 'Illuminate\Support\Facades\Event';
    }

    // ----------[ Tests ]----------

    /**
     * No test fakes every event: a bare Event::fake() fakes Eloquent's saved and deleted too, so the event unit would
     * capture nothing; a test names its business events through TestCase::fakeBusinessEvents or Event::fake([...]).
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
                    new FixtureCase('a direct dispatch in a checked folder is named', [
                        'tests/Fixtures/Bus/Bypass/DispatchesDirectly.php',
                        'tests/Fixtures/Bus/Bypass',
                    ], [
                        [
                            'line' => 14,
                            'method' => 'dispatchSync',
                            'class' => 'Illuminate\Support\Facades\Bus',
                        ],
                        [
                            'line' => 14,
                            'method' => 'transaction',
                            'class' => null,
                        ],
                        [
                            'line' => 15,
                            'method' => 'statement',
                            'class' => null,
                        ],
                    ]),
                    new FixtureCase('a raw transaction and its sql are found (1)', [
                        'tests/Fixtures/Bus/Bypass/OpensTransaction.php',
                        'tests/Fixtures/Bus/Bypass/SetsTransactionLimit.php',
                        'tests/Fixtures/Bus/Bypass',
                    ], [
                        [
                            'line' => 14,
                            'method' => 'dispatchSync',
                            'class' => 'Illuminate\Support\Facades\Bus',
                        ],
                        [
                            'line' => 14,
                            'method' => 'transaction',
                            'class' => null,
                        ],
                        [
                            'line' => 15,
                            'method' => 'statement',
                            'class' => null,
                        ],
                    ]),
                ];
            }

            private const string HOW_TO_FIX = 'Name the faked events with fakeBusinessEvents(...):';

            public function test_no_test_fakes_every_event(): void
            {
                $folders = [base_path('tests'), ...DomainFileReader::domainFolders('tests')];

                $found = CodeValidatorRegistry::findingsInFolders(CallScan::class, $folders);

                $this->assertNoResults(CallScan::bareEventFakesIn($found), self::HOW_TO_FIX);
            }
        };
    }
}
