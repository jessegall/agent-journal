<?php

declare(strict_types=1);

namespace App\Drivers\Support;

use App\Drivers\Dtos\ThinkingBatch;
use App\Support\Secrets\SecretStreamMask;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The thinking of the turn a kept provider runs, masked as it arrives and handed out in batches of at most 4 KiB or
 * 100 milliseconds; with no mask for its secrets the turn shows no thinking at all.
 */
final class TurnThinkingBuffer
{
    public const int BATCH_BYTE_LIMIT = 4096;

    public const float BATCH_SECONDS = 0.1;

    private string $pending = '';

    private float $pendingSince = 0.0;

    private int $sequence = 0;

    /**
     * @param  Option<SecretStreamMask>  $mask
     */
    private function __construct(private readonly Option $mask) {}

    /**
     * The buffer of a turn whose provider may show these secrets; none known gives a buffer that keeps nothing.
     *
     * @param  Option<list<string>>  $secrets
     */
    public static function of(Option $secrets): self
    {
        return new self($secrets->flatMap(SecretStreamMask::of(...)));
    }

    /**
     * Takes a piece of thinking and holds what no secret can still be completing.
     */
    public function take(string $piece): void
    {
        if ($this->mask->isDefined()) {
            $this->hold($this->mask->get()->feed($piece));
        }
    }

    /**
     * The turn ended cleanly: what the mask still held is safe to show.
     */
    public function finish(): void
    {
        if ($this->mask->isDefined()) {
            $this->hold($this->mask->get()->finish());
        }
    }

    /**
     * The turn broke off: what the mask still held is dropped unseen.
     */
    public function discard(): void
    {
        if ($this->mask->isDefined()) {
            $this->mask->get()->discard();
        }
    }

    /**
     * Whether the held text fills a batch or has waited a batch's time, at this monotonic moment in seconds.
     */
    public function isDue(float $now): bool
    {
        $isFull = strlen($this->pending) >= self::BATCH_BYTE_LIMIT;
        $hasWaited = $now - $this->pendingSince >= self::BATCH_SECONDS;

        return $this->pending !== '' && ($isFull || $hasWaited);
    }

    /**
     * The held text as the next batch, or none when nothing is held.
     *
     * @return Option<ThinkingBatch>
     */
    public function drain(): Option
    {
        $isEmpty = $this->pending === '';

        if ($isEmpty) {
            return None::create();
        }

        $batch = new ThinkingBatch(++$this->sequence, $this->pending);
        $this->pending = '';

        return Some::create($batch);
    }

    private function hold(string $safe): void
    {
        $isFirst = $this->pending === '';

        if ($isFirst) {
            $this->pendingSince = hrtime(true) / 1e9;
        }

        $this->pending .= $safe;
    }
}
