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

/**
 * A test never waits out real time: it travels in time, or waits for what it waits on, such as a pipe. The fault is a
 * call of sleep, usleep, time_nanosleep or time_sleep_until in a test class; the support methods that drive a real terminal
 * program are not test classes. Each finding is "line<TAB>function".
 *
 * @extends CodeValidator<string>
 */
final readonly class WaitingTestValidator extends CodeValidator
{
    /**
     * The waits.
     */
    private const array WAITS = [
        'sleep',
        'usleep',
        'time_nanosleep',
        'time_sleep_until',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'waiting-tests:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*Test.php',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('tests'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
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
                    new FixtureCase('a test that sleeps is caught and one that waits on a pipe passes', ['tests/Fixtures/WaitingTests'], ["13\tusleep"]),
                ];
            }
        };
    }
}
