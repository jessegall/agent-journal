<?php

declare(strict_types=1);

namespace App\Engine\Health\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Health\Dto\ActivityShare;
use App\Engine\Health\Models\AgentActivity;

/**
 * Agents show another number of command starts now: every row of each of them, with the number of the last whole
 * minute.
 */
final readonly class AgentActivityRecorded implements BusMessage
{
    /**
     * @param  list<ActivityShare>  $shares
     */
    public function __construct(public array $shares) {}

    /**
     * The rows of the agents as they stand in the minute.
     *
     * @param  array<string, AgentActivity>  $rows
     * @param  list<string>  $actorIds
     * @param  int  $minute
     * @return self
     */
    public static function of(array $rows, array $actorIds, int $minute): self
    {
        $wanted = array_flip($actorIds);
        $shares = [];

        foreach ($rows as $row) {
            if (isset($wanted[$row->actor_id])) {
                $shares[] = ActivityShare::of($row, $minute);
            }
        }

        return new self($shares);
    }
}
