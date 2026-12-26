<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use Override;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\Vue\ScriptExpression;

/**
 * Finds real-time waits in test classes and timed delays in frontend tests. Each finding is "line<TAB>function".
 *
 * @extends CodeValidator<string>
 */
final readonly class WaitingTestValidator extends CodeValidator
{
    private const array WAITS = ['sleep', 'usleep', 'time_nanosleep', 'time_sleep_until'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'waiting-tests:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*Test.php', '*.test.ts'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('tests'), base_path('domain'), base_path('resources/js')];
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tools/refactoring/PHP/Support/Vue/ScriptExpression.php'),
            base_path('tools/refactoring/PHP/Support/Vue/ScriptText.php'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.test.ts')) {
            return self::scriptWaits($file->code);
        }

        $waits = array_filter(NodeIndex::findInstanceOf($file->statements, FuncCall::class), self::isWait(...));

        return array_values(array_map(self::findingOf(...), $waits));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A test never waits out real time: travel in time, or wait for what it waits on, such as a pipe.';
    }

    /**
     * The calls that specify a positive delay in a frontend test.
     *
     * @return list<string>
     */
    private static function scriptWaits(string $code): array
    {
        if (! str_contains($code, 'setTimeout')) {
            return [];
        }

        $timers = new ScriptExpression($code)->callsTo('setTimeout');
        $findings = [];

        foreach ($timers as $offset => $arguments) {
            $delay = $arguments[1] ?? '';

            if (is_numeric($delay) && (float) $delay > 0) {
                $line = substr_count($code, "\n", 0, $offset) + 1;
                $findings[] = "{$line}\tsetTimeout";
            }
        }

        return $findings;
    }

    /**
     * Whether the call is one that waits out real time.
     */
    private static function isWait(FuncCall $call): bool
    {
        return $call->name instanceof Name && in_array($call->name->toLowerString(), self::WAITS, true);
    }

    /**
     * The finding of one wait: its line and the function.
     */
    private static function findingOf(FuncCall $call): string
    {
        $name = $call->name instanceof Name ? $call->name->toString() : '';

        return "{$call->getStartLine()}\t{$name}";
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
                        'a test that sleeps is caught and one that waits on a pipe passes',
                        ['tests/Fixtures/WaitingTests/PollingTest.php'],
                        ["13\tusleep"],
                    ),
                    new FixtureCase(
                        'a delayed frontend timer is caught but yielding to the event loop passes',
                        ['tests/Fixtures/WaitingTests/Timer.test.ts'],
                        ["2\tsetTimeout"],
                    ),
                ];
            }
        };
    }
}
