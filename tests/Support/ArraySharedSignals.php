<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Utils\Contracts\SharedSignals;
use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Carbon;
use Override;

/**
 * The signals of a test, kept in its own memory. A wait moves the clock on by its seconds, or by half once the signal is given in the middle of it.
 */
#[Singleton]
final class ArraySharedSignals implements SharedSignals
{
    /**
     * The seconds of each wait, in their order.
     *
     * @var list<int>
     */
    public array $waits = [];

    /**
     * @var array<string, true>
     */
    private array $rung = [];

    /**
     * @var Option<Closure(): mixed>
     */
    private Option $meanwhile;

    public function __construct()
    {
        $this->meanwhile = new None();
    }

    /**
     * Has this happen during each wait, as what another program does then.
     *
     * @param  Closure(): mixed  $work
     */
    public function whileWaiting(Closure $work): void
    {
        $this->meanwhile = new Some($work);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ring(string $key, int $seconds): void
    {
        $this->rung[$key] = true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function wait(string $key, int $seconds): void
    {
        $this->waits[] = $seconds;
        $half = intdiv($seconds, 2);

        Carbon::setTestNow(Carbon::now()->addSeconds($half));

        foreach ($this->meanwhile as $work) {
            $work();
        }

        if (! isset($this->rung[$key])) {
            Carbon::setTestNow(Carbon::now()->addSeconds($seconds - $half));
        }
    }
}
