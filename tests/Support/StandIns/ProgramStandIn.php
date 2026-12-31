<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Date;
use Override;

/**
 * A program of a driver that is not there: it answers what the journal writes to it as the real one does, with a provider
 * that behaves as the test says. A silence moves the clock of the test, so nothing waits for real.
 */
abstract class ProgramStandIn implements DriverConnection
{
    /**
     * What it writes still: a line, or for how many seconds it is silent.
     *
     * @var list<string|int>
     */
    private array $outputs = [];

    /**
     * @param  Closure(string): ProviderCase  $caseOf  how the provider behaves for the model
     * @param  Closure(): void  $onSilence  runs while it is silent
     */
    public function __construct(protected readonly Closure $caseOf, private readonly Closure $onSilence) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function readLine(): Option
    {
        while (is_int($this->outputs[0] ?? null)) {
            $this->pass(CarbonImmutable::now()->addSeconds($this->outputs[0]));
        }

        return Option::fromValue(array_shift($this->outputs));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function hasLineBefore(CarbonImmutable $moment): bool
    {
        if (! is_int($this->outputs[0] ?? null)) {
            return true;
        }

        $end = CarbonImmutable::now()->addSeconds($this->outputs[0]);

        // A moment that is over already never turns the clock back.
        $this->pass($end->min($moment)->max(CarbonImmutable::now()));

        return $end->isBefore($moment);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endInput(): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function letGo(): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function close(): void {}

    /**
     * Has it write the lines, a text as it stands, with a silence for each number between them.
     *
     * @param  array<string, mixed>|int|string  ...$outputs
     */
    final protected function put(array|int|string ...$outputs): void
    {
        foreach ($outputs as $output) {
            $this->outputs[] = is_array($output) ? json_encode($output, JSON_THROW_ON_ERROR) : $output;
        }
    }

    /**
     * Moves the clock to the moment, within the silence it is in.
     */
    private function pass(CarbonImmutable $moment): void
    {
        $left = (int) $this->outputs[0] - (int) round(CarbonImmutable::now()->diffInSeconds($moment));

        array_shift($this->outputs);

        if ($left > 0) {
            array_unshift($this->outputs, $left);
        }

        Date::setTestNow($moment);

        ($this->onSilence)();
    }
}
