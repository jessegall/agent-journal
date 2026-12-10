<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\Exceptions\NumberChanged;
use App\Deprecated\Models\Support\Numbers\NumberObserver;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Models\GlobalGroup;
use App\Deprecated\Records\Models\NumberGroup;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The model side of Numbered: numbered within the journal unless the model names another holder, given its number
 * as it is created, and never renumbered after.
 *
 * @property string $number_group_id
 * @property int $number
 *
 * @phpstan-require-implements Numbered
 *
 * @deprecated
 */
trait HasNumber
{
    public static function bootHasNumber(): void
    {
        static::creating([NumberObserver::class, 'creating']);

        static::updating(function (Model $record): void {
            if ($record->isDirty(['number', 'number_group_id'])) {
                throw NumberChanged::for($record);
            }
        });
    }

    public function numberHolder(): Model&LockingModel
    {
        return GlobalGroup::query()->findOrFail(GlobalGroup::JOURNAL_ID);
    }

    /**
     * The record with this number in the journal's group for its type, found in one statement through the unique
     * (number_group_id, number) index; the group is read inside it, never created.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function numberedInJournal(Builder $query, int $number): void
    {
        $groupIds = NumberGroup::query()->ofJournal($query->getModel()->getMorphClass())->select('id');

        $query->where($query->qualifyColumn('number'), $number)
            ->whereIn($query->qualifyColumn('number_group_id'), $groupIds);
    }

    /**
     * The record this reference names: a number in the journal's group for its type, or an id.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withReference(Builder $query, int|string $reference): void
    {
        if ($this->isReferenceInteger($reference)) {
            $query->numberedInJournal($reference);

            return;
        }

        $query->whereKey($reference);
    }

    public function assignNumber(string $groupId, int $number): void
    {
        $this->number_group_id = $groupId;
        $this->number = $number;
    }

    /** @phpstan-assert-if-true int $reference */
    private function isReferenceInteger(int|string $reference): bool
    {
        return is_int($reference);
    }
}
