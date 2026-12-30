<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

/**
 * The broadcast of the lines the log of the running update gained, to the pages that have the log open.
 */
final readonly class UpdateLogShown implements ShouldBroadcast, ShouldRescue
{
    use BroadcastsAfterAnswer;
    use SentToViewers;

    /**
     * @param  list<string>  $viewerIds
     * @param  int  $after  how many lines of the log stand above these
     * @param  list<string>  $lines
     */
    public function __construct(public array $viewerIds, public int $after, public array $lines) {}

    /**
     * The event name the dialog of the log listens for.
     */
    public function broadcastAs(): string
    {
        return 'UpdateLogShown';
    }

    /**
     * The lines with where they stand.
     *
     * @return array{after: int, lines: list<string>}
     */
    public function broadcastWith(): array
    {
        return [
            'after' => $this->after,
            'lines' => $this->lines,
        ];
    }
}
