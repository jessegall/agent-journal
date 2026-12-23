<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use Carbon\CarbonImmutable;

/**
 * The kept messages that running commands send now, so the outbox leaves them alone for as long as that takes.
 */
final class MessagesBeingSent
{
    /**
     * After how long the messages are renewed in the outbox, in seconds: well before it sends them itself.
     */
    private const int RENEW_AFTER_SECONDS = 20;

    /**
     * @var list<string>
     */
    private array $ids = [];

    private CarbonImmutable $renewedAt;

    public function __construct(private readonly BusOutbox $outbox)
    {
        $this->renewedAt = CarbonImmutable::now();
    }

    /**
     * Counts the messages a command just kept as being sent.
     *
     * @param  list<string>  $ids
     */
    public function add(array $ids): void
    {
        if ($this->ids === []) {
            $this->renewedAt = CarbonImmutable::now();
        }

        $this->ids = [...$this->ids, ...$ids];
    }

    /**
     * Counts the messages as being sent no longer.
     *
     * @param  list<string>  $ids
     */
    public function remove(array $ids): void
    {
        $this->ids = array_values(array_diff($this->ids, $ids));
    }

    /**
     * Renews the messages in the outbox when that is due, as they are still being sent.
     */
    public function holdOn(): void
    {
        if ($this->ids === [] || $this->renewedAt->addSeconds(self::RENEW_AFTER_SECONDS)->isFuture()) {
            return;
        }

        $this->outbox->renew($this->ids);

        $this->renewedAt = CarbonImmutable::now();
    }
}
