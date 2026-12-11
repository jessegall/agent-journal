<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The method and static calls of a file, each with its line, the method name and, for a static call or a call on a
 * named class, the class it names.
 *
 * @extends ArchitectureValidator<array{line: int, method: string, class: string|null}>
 */
final readonly class CallScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'calls-1';
    }

    public function collect(ParsedFile $file): array
    {
        return self::of($file);
    }

    /**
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
            $calls[] = ['line' => $call->getStartLine(), 'method' => $call->name->toString(), 'class' => $class];
        }

        return $calls;
    }

    // ----------[ Tests ]----------

    /**
     * No test fakes every event: a bare Event::fake() fakes Eloquent's saved and deleted too, so the event unit would
     * capture nothing; a test names its business events through TestCase::fakeBusinessEvents or Event::fake([...]).
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a direct dispatch in a checked folder is named', ['tests/Deprecated/Fixtures/Bus/Bypass/DispatchesDirectly.php', 'tests/Deprecated/Fixtures/Bus/Bypass'], [['line' => 14, 'method' => 'dispatchSync', 'class' => 'Illuminate\Support\Facades\Bus'], ['line' => 14, 'method' => 'transaction', 'class' => null], ['line' => 15, 'method' => 'statement', 'class' => null]]), new FixtureCase('a raw transaction and its sql are found (1)', ['tests/Deprecated/Fixtures/Bus/Bypass/OpensTransaction.php', 'tests/Deprecated/Fixtures/Bus/Bypass/SetsTransactionLimit.php', 'tests/Deprecated/Fixtures/Bus/Bypass'], [['line' => 14, 'method' => 'dispatchSync', 'class' => 'Illuminate\Support\Facades\Bus'], ['line' => 14, 'method' => 'transaction', 'class' => null], ['line' => 15, 'method' => 'statement', 'class' => null]])];
            }

            private const string HOW_TO_FIX = 'Name the faked events with fakeBusinessEvents(...):';

            public function test_no_test_fakes_every_event(): void
            {
                $folders = [base_path('tests'), ...DomainFileReader::domainFolders('tests')];
                $bare = [];

                foreach (ArchitectureTester::findingsInFolders(CallScan::class, $folders) as $path => $calls) {
                    $lines = file($path) ?: [];

                    foreach ($calls as $call) {
                        $isEventFake = $call['method'] === 'fake' && $call['class'] === 'Illuminate\Support\Facades\Event';
                        $line = $lines[$call['line'] - 1] ?? '';

                        if ($isEventFake && preg_match('/::fake\(\s*\)/', $line) === 1) {
                            $bare[] = substr($path, strlen(base_path()) + 1).":{$call['line']}";
                        }
                    }
                }

                $this->assertNoResults(array_values(array_unique($bare)), self::HOW_TO_FIX);
            }
        };
    }
}
