<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Limits turn deliveries by the messages they hold, with the one operator that reads the index on message_ids.
 */
final readonly class HeldMessageCondition
{
    /**
     * Keeps the deliveries that hold any of the messages; none when no message is given.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $deliveries
     * @param  list<string>  $messageIds
     * @return void
     */
    public static function anyOf(Builder $deliveries, array $messageIds): void
    {
        $ids = implode(',', $messageIds);

        $deliveries->whereRaw("message_ids ??| string_to_array(?, ',')", [$ids]);
    }
}
