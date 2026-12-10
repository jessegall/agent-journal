<?php

declare(strict_types=1);

namespace App\Models\Support\Concerns;

use App\Models\Support\Attributes\ResolverNarrowing;
use App\Records\Dtos\RecordChange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps the rows made or changed in a window, newest change first, and gives each as a change for a source to list.
 */
trait FindsChangedRecords
{
    /**
     * The most changes of one record type a change source lists.
     */
    public const int CHANGE_LIMIT = 200;

    /**
     * The rows changed in the window, newest first, at most the change limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing, ResolverNarrowing, ResolverNarrowing, ResolverNarrowing]
    protected function changedBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->where('updated_at', '>=', $from)
            ->where('updated_at', '<', $until)
            ->orderByDesc('updated_at')
            ->limit(self::CHANGE_LIMIT);
    }

    /**
     * This row as a change in the window starting at the time given, under the name an agent reads it by.
     */
    public function changeSince(CarbonImmutable $from, string $reference, string $summary): RecordChange
    {
        $createdAt = $this->asDateTime($this->getAttribute($this->getCreatedAtColumn()))->toImmutable();
        $updatedAt = $this->asDateTime($this->getAttribute($this->getUpdatedAtColumn()))->toImmutable();

        return RecordChange::ofRecord($reference, $summary, $createdAt, $updatedAt, $from);
    }
}
