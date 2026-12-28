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

    public string $connection;

    public int $timeout;

    public function __construct(public string $linkId)
    {
        $this->connection = 'long';
        $this->timeout = 150;
    }

    /**
     * Exchanges, unless another worker does so now.
     */
    public function handle(HostExchanger $exchanger, CacheManager $cache): void
    {
        $lock = $cache->lock("journal-link:{$this->linkId}:exchange", self::LOCK_SECONDS);

        if (! $lock->get()) {
            return;
        }

        try {
            $this->exchangeAll($exchanger);
        } finally {
            $lock->release();
        }
    }

    /**
     * Exchanges until neither side has more, or this worker did its share.
     */
    private function exchangeAll(HostExchanger $exchanger): void
    {
        $endsAt = hrtime(true) + self::WORK_SECONDS * 1_000_000_000;

        for ($count = 0; $count < self::MOST && hrtime(true) < $endsAt; $count++) {
            if (! $exchanger->exchange($this->linkId)) {
                return;
            }
        }
    }
}
