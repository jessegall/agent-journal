<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Http\Data\Health\AgentActivityRowData;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of the rows of the table of what agents do that changed, so an open table changes those rows alone.
 */
final readonly class AgentActivityShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * @param  list<string>  $viewerIds
     * @param  string  $subject  the table: the one of Health, or that of a machine by its id
     * @param  list<AgentActivityRowData>  $rows
     */
    public function __construct(public array $viewerIds, public string $subject, public array $rows) {}

    /**
     * The event name an open table listens for.
     */
    public function broadcastAs(): string
    {
        return 'AgentActivityShown';
    }

    /**
     * The table and the rows that changed.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'subject' => $this->subject,
            'rows' => array_map(static fn (AgentActivityRowData $row): array => $row->toArray(), $this->rows),
        ];
    }
}
