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

    /**
     * The sent messages whose commands ran within the delivery of another.
     *
     * @var list<string>
     */
    private array $settled = [];

    private int $depth = 0;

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
    public function begin(array $ids): void
    {
        if ($this->ids === []) {
            $this->renewedAt = CarbonImmutable::now();
        }

        $this->ids = [...$this->ids, ...$ids];
        $this->depth++;
    }

    /**
     * Releases messages that need recovery and gives every sent id once the outer delivery finishes.
     *
     * @param  list<string>  $ids
     * @param  list<string>  $sent
     * @return list<string>
     */
    public function finish(array $ids, array $sent): array
    {
        $failed = array_diff($ids, $sent);

        $this->ids = array_values(array_diff($this->ids, $failed));
        $this->settled = [...$this->settled, ...$sent];
        $this->depth--;

        if ($this->depth > 0) {
            return [];
        }

        $settled = $this->settled;

        $this->settled = [];
        $this->ids = [];

        return $settled;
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
