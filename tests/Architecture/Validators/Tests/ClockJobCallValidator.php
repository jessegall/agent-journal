<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Tests;

use App\Engine\Domains\Attributes\RunEvery;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ClockJobCallReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Tests\ClockJobCallWriter;

/**
 * A test runs a job of the clock through the container, never by calling its handle() itself: only the container's
 * call runs it while nobody acts, as the clock does. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ClockJobCallValidator extends CodeValidator
{
    private const string FAULT = 'a job of the clock run past the container, so it acts as the test does';

    private const string HANDED = 'parameters handed to a job of the clock, which its run without an actor drops';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'clock-job-call:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return self::testFolders();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isClockJob = static fn (string $class): bool => $file->reflectorOf($class)
            ->map(static fn ($reflector): bool => $reflector->hasAttribute(RunEvery::class))
            ->getOrElse(false);

        $faults = [];

        foreach (ClockJobCallReader::callsIn($file->statements, $isClockJob) as $call) {
            $faults[] = "{$call->getStartLine()}\t".self::FAULT;
        }

        foreach (ClockJobCallReader::handedCallsIn($file->statements, $isClockJob) as $call) {
            $faults[] = "{$call->getStartLine()}\t".self::HANDED;
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Run a job of the clock with $this->app->call([$job, \'handle\']) or dispatch_sync($job). '
            .'php tools/refactor clock-job-calls does it. Put a fake in the container with instance().';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ClockJobCallWriter();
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
            public function fixtures(): array
            {
                $fault = "\ta job of the clock run past the container, so it acts as the test does";
                $handed = "\tparameters handed to a job of the clock, which its run without an actor drops";

                return [
                    new FixtureCase(
                        'handle() on a job of the clock is found, and the container and another class are not',
                        ['tests/Fixtures/ClockJobCalls'],
                        ["16{$fault}", "17{$fault}", "18{$fault}", "21{$fault}", "30{$fault}", "22{$handed}"],
                    ),
                ];
            }
        };
    }
}
