<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Records\Dtos\RecordChange;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds the rows made or changed in a window, newest change first, and gives each as a change for a source to list.
 */
trait FindsChangedRecords
{
    /**
     * @return Collection<int, self>
     */
    public static function findChangedBetween(CarbonImmutable $from, CarbonImmutable $until, int $limit): Collection
    {
        return self::query()
            ->where('updated_at', '>=', $from)
            ->where('updated_at', '<', $until)
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();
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
