<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Http\Data\ShownProcessData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * The broadcast of what a running process did, to a user who has it on an open page, so no page asks for it.
 */
final readonly class ProcessShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(public string $userId, public ShownProcessData $process) {}

    /**
     * The channel of the user.
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->userId);
    }

    /**
     * The event name every place that shows a process listens for.
     */
    public function broadcastAs(): string
    {
        return 'ProcessShown';
    }

    /**
     * The process with what changed of it.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['process' => $this->process->toArray()];
    }
}
