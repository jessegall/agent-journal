<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\Contracts\OtherLinks;

/**
 * What the public links of every store together have taken: the open places and the keys.
 */
final readonly class SharedLinkUse
{
    /**
     * The most links the journal has open at once, over all stores.
     */
    public const int LINK_LIMIT = 100;

    public function __construct(private Journal $journal) {}

    /**
     * How many links are open in all.
     */
    public function openCount(): int
    {
        return $this->openShared() + $this->openElsewhere();
    }

    /**
     * How many links of shared records are open.
     */
    public function openShared(): int
    {
        return SharedLink::query()->open()->count();
    }

    /**
     * How many links the other stores have open.
     */
    public function openElsewhere(): int
    {
        $count = 0;

        foreach ($this->journal->extensions()->implementing(OtherLinks::class)->make() as $other) {
            $count += $other->openCount();
        }

        return $count;
    }

    /**
     * Whether a link of a shared record opens with a key of this digest.
     */
    public function sharedHoldsKey(string $digest): bool
    {
        return SharedLink::query()->where('key_digest', $digest)->exists();
    }

    /**
     * Whether any link but the one of the record already opens with a key of this digest.
     */
    public function holdsKeyBeside(RecordReference $record, string $digest): bool
    {
        $isShared = SharedLink::query()->where('key_digest', $digest)
            ->whereNot(static fn ($own) => $own->where('record_type', $record->type)->where('record_id', $record->id))
            ->exists();

        foreach ($this->journal->extensions()->implementing(OtherLinks::class)->make() as $other) {
            $isShared = $isShared || $other->holdsKey($digest);
        }

        return $isShared;
    }
}
