<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Data\RunningCommandData;
use App\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * An agent's activity line changed: each user who shares an inbox with the agent receives the new line, once, and shows it
 * with no page read.
 */
final readonly class RunningCommandChanged implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;
    use DefersUntilCommit;

    public const string NAME = 'agent.running-command';

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(public array $userIds, public RunningCommandData $command) {}

    public function broadcastAs(): string
    {
        return self::NAME;
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return $this->command->toArray();
    }
}
