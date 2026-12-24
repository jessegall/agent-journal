<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\JournalLinks\Support\HostExchanger;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Exchanges with the host of a link until neither side has more, one worker at a time for each link.
 */
final readonly class ExchangeWithHost implements BusMessage, ShouldQueue
{
    /**
     * How many questions one worker asks at most; what is left goes with the next.
     */
    private const int MOST = 10;

    /**
     * After how many seconds a worker asks no further question, as files can make one take long.
     */
    private const int WORK_SECONDS = 30;

    /**
     * After how many seconds the link is free again when a worker was lost.
     */
    private const int LOCK_SECONDS = 90;

    public function __construct(public string $linkId) {}

    /**
     * Asks and tells, unless another worker does so now.
     */
    public function handle(HostExchanger $exchanger, CacheManager $cache): void
    {
        $lock = $cache->lock("journal-link:{$this->linkId}:exchange", self::LOCK_SECONDS);

        if (! $lock->get()) {
            return;
        }

        $endsAt = hrtime(true) + self::WORK_SECONDS * 1_000_000_000;

        try {
            for ($asked = 0; $asked < self::MOST && hrtime(true) < $endsAt; $asked++) {
                if (! $exchanger->exchange($this->linkId)) {
                    return;
                }
            }
        } finally {
            $lock->release();
        }
    }
}
