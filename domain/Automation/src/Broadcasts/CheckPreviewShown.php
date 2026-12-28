<?php

declare(strict_types=1);

namespace Domain\Automation\Broadcasts;

use App\Http\Live\BroadcastsAfterAnswer;
use App\Http\Live\ViewerChannel;
use Domain\Automation\Data\CheckResultData;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Override;

/**
 * Delivers the outcome of an editor preview to the user who requested it.
 */
final readonly class CheckPreviewShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;

    public function __construct(public string $viewerId, public string $trial, public CheckResultData $result) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function broadcastOn(): PrivateChannel
    {
        return ViewerChannel::of($this->viewerId);
    }

    /**
     * The event for editors with an open preview.
     */
    public function broadcastAs(): string
    {
        return 'automation.check.preview';
    }

    /**
     * The result and the identifier of its request.
     *
     * @return array{trial: string, result: array<string, mixed>}
     */
    public function broadcastWith(): array
    {
        return [
            'trial' => $this->trial,
            'result' => $this->result->toArray(),
        ];
    }
}
