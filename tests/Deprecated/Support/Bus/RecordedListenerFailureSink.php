<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Bus\CommittedListenerFailureReporter as ProductionListenerFailures;
use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use App\Engine\Reflection\Reflector;
use Closure;
use Illuminate\Contracts\Container\Container;
use PHPUnit\Framework\Assert;

/**
 * A test's committed-listener failures: reported and followed up as production does, kept, and once the test ran each
 * one the test did not expect fails it, as does an expected one that never came.
 */
final class RecordedListenerFailureSink implements CommittedListenerFailureReporter
{
    /**
     * @var list<CommittedFactListenerFailed>
     */
    private array $failures = [];

    /**
     * How many times each listener is expected to fail, by its identity: its class, or a closure as 'Closure at' its
     * file and line.
     *
     * @var array<string, int>
     */
    private array $expected = [];

    public function __construct(private readonly Container $container) {}

    public function take(CommittedFactListenerFailed $failure): void
    {
        // Production's sink of this moment, so a test that fakes the exceptions after its start sees the report and
        // the failure is followed up, such as a runtime's continuation retried, as in production.
        $this->container->make(ProductionListenerFailures::class)->take($failure);
        $this->failures[] = $failure;
    }

    /**
     * Expects the listener, a class or the closure itself, to fail this many times on committed facts.
     *
     * @param  class-string|Closure  $listener
     */
    public function expect(string|Closure $listener, int $times = 1): void
    {
        $identity = $listener instanceof Closure ? 'Closure at '.Reflector::locationOf($listener) : $listener;

        $this->expected[$identity] = ($this->expected[$identity] ?? 0) + $times;
    }

    /**
     * Fails the test with every failure it did not expect, and with every expected failure that never came, each
     * naming its event, its listener and its cause.
     */
    public function assertAllExpected(): void
    {
        $left = $this->expected;
        $unexpected = [];

        foreach ($this->failures as $failure) {
            $identity = self::identityOf($failure);

            if (($left[$identity] ?? 0) === 0) {
                $unexpected[] = self::described($failure);

                continue;
            }

            $left[$identity]--;
        }

        $missing = [];

        foreach (array_filter($left) as $identity => $times) {
            $missing[] = "{$identity} was expected to fail {$times} more time(s)";
        }

        Assert::assertSame(
            [[], []],
            [$unexpected, $missing],
            'A listener failed on a committed fact the test did not expect, or an expected listener never failed.',
        );
    }

    /**
     * The identity a failure is matched by: the failed listener's class, or the place of a closure.
     */
    private static function identityOf(CommittedFactListenerFailed $failure): string
    {
        return explode('@', $failure->listener, 2)[0];
    }

    /**
     * The failure as the test's message names it: its listener, its event and its cause.
     */
    private static function described(CommittedFactListenerFailed $failure): string
    {
        $cause = $failure->cause::class;

        return "{$failure->listener} failed on {$failure->event} with {$cause}: {$failure->cause->getMessage()}";
    }
}
