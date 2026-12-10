<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Events;

use App\Deprecated\Http\Data\RunningCommandData;
use App\Deprecated\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use App\Deprecated\Http\Events\WebEvent;

/**
 * An agent's activity line changed: each user who shares an inbox with the agent receives the new line, once, and shows it
 * with no page read.
 *
 * @deprecated
 */
final readonly class RunningCommandChanged implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;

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
