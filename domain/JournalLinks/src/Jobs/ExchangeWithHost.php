<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\JournalLinks\Support\HostExchanger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Exchanges with the host of a link until neither side has more, one worker at a time for each link.
 */
final class ExchangeWithHost implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * How many exchanges one worker does at most; what is left goes with the next.
     */
    private const int MOST = 10;

    /**
     * After how many seconds a worker starts no further exchange, as files can make one take long.
     */
    private const int WORK_SECONDS = 30;

    /**
     * After how many seconds the link is free again when a worker was lost.
     */
    private const int LOCK_SECONDS = 180;

    public int $timeout = 150;

    public function __construct(public readonly string $linkId)
    {
        $this->onConnection('long');
    }

    /**
     * Leaves the work out while another worker exchanges with the host.
     *
     * @return list<WithoutOverlapping>
     */
    public function middleware(): array
    {
        $lock = new WithoutOverlapping($this->linkId);

        return [$lock->dontRelease()->expireAfter(self::LOCK_SECONDS)];
    }

    /**
     * Exchanges until neither side has more, or this worker did its share.
     */
    public function handle(HostExchanger $exchanger): void
    {
        $endsAt = hrtime(true) + self::WORK_SECONDS * 1_000_000_000;

        for ($count = 0; $count < self::MOST && hrtime(true) < $endsAt; $count++) {
            if (! $exchanger->exchange($this->linkId)) {
                return;
            }
        }
    }
}
