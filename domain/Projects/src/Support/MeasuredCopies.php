<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use App\Engine\Options\Some;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Keeps when the copies of each agent are measured again, as measuring reads every file.
 */
final readonly class MeasuredCopies
{
    /**
     * How long, in hours, a size counts.
     */
    private const int KEPT_HOURS = 24;

    /**
     * How long, in hours, a measurement that was queued may take. One that failed is due again after that.
     */
    private const int QUEUED_HOURS = 1;

    public function __construct(private Dispatcher $events) {}

    /**
     * Notes that the copies of the agent are being measured.
     */
    public function noteQueued(string $actorId): void
    {
        ProjectCheckout::measureAgainAt([$actorId], now()->addHours(self::QUEUED_HOURS));
    }

    /**
     * Keeps how many bytes the copies of the agent take, which counts for a day.
     */
    public function record(string $actorId, int $bytes): void
    {
        ProjectCheckout::measureAgainAt([$actorId], now()->addHours(self::KEPT_HOURS));

        $this->events->dispatch(new AgentCopyMeasured($actorId, new Some($bytes)));
    }
}
