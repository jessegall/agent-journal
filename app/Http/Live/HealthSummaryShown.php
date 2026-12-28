<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Http\Data\Health\HealthSummaryData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of the journal's health to its owners, whole, so an open page shows an alert without asking the web app,
 * which may be what hangs.
 */
final readonly class HealthSummaryShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    /**
     * @param  list<string>  $userIds
     * @param  HealthSummaryData  $summary
     */
    public function __construct(public array $userIds, public HealthSummaryData $summary) {}

    /**
     * The channels of the owners.
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->userIds);
    }

    /**
     * The event name the bar above every page listens for.
     */
    public function broadcastAs(): string
    {
        return 'HealthSummaryShown';
    }

    /**
     * The summary as the page receives it when it loads.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['summary' => $this->summary->toArray()];
    }
}
