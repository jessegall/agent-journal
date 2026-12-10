<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use App\Actors\Contracts\Actor;
use Domain\Documents\Data\SettlementCard;
use Domain\Documents\Enums\AttentionStatus;
use Domain\Documents\Events\RecordSettled;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Models\RecordSettlement;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * Settling a document or a report: who may, what a repeated or different reason does, and the settlement history.
 *
 * @deprecated
 */
trait Settles
{
    /**
     * Settles the record for this reason and announces it; the same reason again changes nothing, another one is
     * refused. Who may is decided before, and the settlement row is written beside it, by the caller.
     *
     * @param  Option<RecordSettlement>  $last  the record's first settlement, the one a settled record keeps
     */
    public function settle(string $reason, Option $last): bool
    {
        $lastReason = $last->map(static fn (RecordSettlement $settlement) => $settlement->reason)->getOrElse('');

        if ($this->wasSettledForSameReason($lastReason, $reason)) {
            return false;
        }

        if ($this->attention === AttentionStatus::Settled) {
            throw SettlementRefused::settledFor($lastReason);
        }

        $this->recordSettlement();
        $this->raise(new RecordSettled($this));

        return true;
    }

    /**
     * Whether the actor created the record.
     */
    public function isCreatedBy(Actor $actor): bool
    {
        return $this->creator_type === $actor->actorType() && $this->creator_id === $actor->actorId();
    }

    /**
     * How the record was settled, newest first.
     *
     * @return list<SettlementCard>
     */
    public function settlementCards(): array
    {
        $cards = $this->settlements->map(static fn (RecordSettlement $settlement) => $settlement->card);

        return array_values($cards->all());
    }

    private function recordSettlement(): void
    {
        $this->attention = AttentionStatus::Settled;
        $this->saveAndAssert();
    }

    private function wasSettledForSameReason(mixed $lastReason, string $reason): bool
    {
        return $this->attention === AttentionStatus::Settled && $lastReason === $reason;
    }

    /**
     * The record's latest settlement, none while it was never settled.
     *
     * @return HasOne<RecordSettlement, $this>
     */
    public function lastSettlement(): HasOne
    {
        return $this->hasOne(RecordSettlement::class, 'parent_id')
            ->where('parent_type', static::linkType())
            ->orderByDesc('settled_at')
            ->orderByDesc('id');
    }

    /**
     * Every settlement of the record, newest first.
     *
     * @return HasMany<RecordSettlement, $this>
     */
    public function settlements(): HasMany
    {
        return $this->hasMany(RecordSettlement::class, 'parent_id')
            ->where('parent_type', static::linkType())
            ->orderByDesc('settled_at')
            ->orderByDesc('id');
    }
}
