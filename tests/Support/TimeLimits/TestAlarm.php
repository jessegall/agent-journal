<?php

declare(strict_types=1);

namespace Tests\Support\TimeLimits;

use App\Engine\Reflection\Reflector;
use Tests\Support\TimeLimits\Exceptions\ProcessorTimeUnreadable;
use Tests\Support\TimeLimits\Exceptions\TestTimedOut;
use Tests\Support\UnitTestClass;

/**
 * The alarm that stops a test past its limit by raising TestTimedOut on SIGALRM: DEFAULT_SECONDS, UNIT_SECONDS for a
 * unit test or its #[TimeLimit], and PREPARATION_SECONDS for its preparation. It counts processor time, with
 * WALL_CLOCK_FACTOR times the limit on the clock, and remembers that it rang.
 */
final class TestAlarm
{
    public const int DEFAULT_SECONDS = 2;

    /**
     * A unit test's limit: the shortest the alarm holds, as it counts whole seconds.
     */
    public const int UNIT_SECONDS = 1;

    public const int PREPARATION_SECONDS = 60;

    /**
     * How many times its limit a test may take on the clock while its own processor time stays under the limit.
     */
    public const int WALL_CLOCK_FACTOR = 4;

    /**
     * How long a test whose alarm rang may take to end.
     */
    public const int ENDING_SECONDS = 20;

    private static TestTimedOut|null $rang = null;

    /**
     * @return bool
     */
    public static function isAvailable(): bool
    {
        return function_exists('pcntl_alarm')
            && function_exists('pcntl_signal')
            && function_exists('pcntl_async_signals');
    }

    /**
     * @param  string  $test
     * @return void
     */
    public static function armForPreparation(string $test): void
    {
        self::arm(self::PREPARATION_SECONDS, fn () => throw TestTimedOut::preparing($test, self::PREPARATION_SECONDS));
    }

    /**
     * @param  string  $className
     * @param  string  $methodName
     * @return void
     */
    public static function armForTest(string $className, string $methodName): void
    {
        $seconds = self::secondsFor($className, $methodName);

        self::arm($seconds, fn () => throw TestTimedOut::after("{$className}::{$methodName}", $seconds));
    }

    /**
     * Gives the checks on what a test did the time its preparation gets, as they are no part of the test. One that ran
     * out of its own time stays so, and without a running limit there is none to set.
     *
     * @param  string  $test
     * @return void
     */
    public static function armForChecks(string $test): void
    {
        if (! self::isAvailable() || self::hasRung()) {
            return;
        }

        $secondsLeft = pcntl_alarm(0);

        if ($secondsLeft === 0) {
            return;
        }

        self::arm(self::PREPARATION_SECONDS, fn () => throw TestTimedOut::checking($test, self::PREPARATION_SECONDS));
    }

    /**
     * @return void
     */
    public static function disarm(): void
    {
        pcntl_alarm(0);
    }

    /**
     * Whether the alarm rang for the test now running, even when the test caught what it threw.
     */
    public static function hasRung(): bool
    {
        return self::$rang !== null;
    }

    /**
     * @throws TestTimedOut always: the timeout the alarm raised for the running test
     */
    public static function throwTimeout(): never
    {
        throw self::$rang ?? TestTimedOut::after('the running test', self::DEFAULT_SECONDS);
    }

    /**
     * @param  string  $className
     * @param  string  $methodName
     * @return int
     */
    public static function secondsFor(string $className, string $methodName): int
    {
        $test = Reflector::find($className)->filter(fn (Reflector $type) => $type->isClass());

        if ($test->isEmpty() || ! $test->get()->hasMethod($methodName)) {
            return self::DEFAULT_SECONDS;
        }

        foreach ([$test->get()->method($methodName), $test->get()] as $declaration) {
            if ($declaration->hasAttribute(TimeLimit::class)) {
                return $declaration->attribute(TimeLimit::class)->seconds;
            }
        }

        if (UnitTestClass::is($className)) {
            return self::UNIT_SECONDS;
        }

        return self::DEFAULT_SECONDS;
    }

    /**
     * @param  int  $seconds
     * @param  callable(): never  $whenRunOut
     */
    private static function arm(int $seconds, callable $whenRunOut): void
    {
        self::$rang = null;

        $processorStart = self::processorSeconds();
        $clockStart = hrtime(true);
        $clockLimit = $seconds * self::WALL_CLOCK_FACTOR;

        pcntl_async_signals(true);

        pcntl_signal(SIGALRM, function () use ($seconds, $whenRunOut, $processorStart, $clockStart, $clockLimit): void {
            $processorLeft = $seconds - (self::processorSeconds() - $processorStart);
            $clockLeft = $clockLimit - (hrtime(true) - $clockStart) / 1e9;

            if ($processorLeft > 0 && $clockLeft > 0) {
                pcntl_alarm(max(1, (int) ceil(min($processorLeft, $clockLeft))));

                return;
            }

            try {
                $whenRunOut();
            } catch (TestTimedOut $timeout) {
                self::$rang = $timeout;
                self::endProcessWhenItGoesOn($timeout);

                throw $timeout;
            }
        });

        pcntl_alarm($seconds);
    }

    /**
     * Ends the whole process when the test catches what the alarm threw and goes on: its loop would hold up every other
     * test. The runner then fails this test and runs the rest in a new process.
     */
    private static function endProcessWhenItGoesOn(TestTimedOut $timeout): void
    {
        pcntl_signal(SIGALRM, static function () use ($timeout): void {
            fwrite(STDERR, "{$timeout->getMessage()} It caught that and went on, so its process ends.\n");

            posix_kill(getmypid() ?: 0, SIGKILL);
        });

        pcntl_alarm(self::ENDING_SECONDS);
    }

    /**
     * The processor time this process has spent, in its own code and in the kernel on its behalf.
     */
    private static function processorSeconds(): float
    {
        $usage = getrusage();

        if ($usage === false) {
            throw ProcessorTimeUnreadable::fromSystem();
        }

        return $usage['ru_utime.tv_sec'] + $usage['ru_utime.tv_usec'] / 1e6
            + $usage['ru_stime.tv_sec'] + $usage['ru_stime.tv_usec'] / 1e6;
    }
}
