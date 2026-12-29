<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Dto\RecordReceiver;

/**
 * Gives the agents a viewer can give a record to or share one with.
 */
interface RecordReceiverSource
{
    /**
     * Every agent the viewer can choose, the newest ones when there are very many.
     *
     * @return list<RecordReceiver>
     */
    public function receivers(): array;

    /**
     * The newest agents whose name or chat holds the words, or the newest of all without words.
     *
     * @param  Option<string>  $words
     * @param  int  $maximum
     * @return list<RecordReceiver>
     */
    public function newestReceivers(int $maximum, Option $words = new None()): array;

    /**
     * Those of the actors the viewer can choose.
     *
     * @param  list<string>  $actorIds
     * @return list<RecordReceiver>
     */
    public function receiversAmong(array $actorIds): array;
}
