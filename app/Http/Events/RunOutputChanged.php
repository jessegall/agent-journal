<?php

declare(strict_types=1);

namespace App\Http\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Events\Concerns\BroadcastsToUsers;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/**
 * Notifies the recipient's terminals that a run printed more, at most once a second, so each reads the lines after its
 * own cursor.
 */
final readonly class RunOutputChanged implements ShouldBroadcast, WebEvent
{
    use BroadcastsToUsers;
    use DefersUntilCommit;

    public const string NAME = 'process.output-changed';

    /**
     * @param  list<string>  $userIds
     */
    public function __construct(public string $runId, private array $userIds) {}

    public function broadcastAs(): string
    {
        return self::NAME;
    }

    /**
     * @return array{runId: string}
     */
    public function broadcastWith(): array
    {
        return ['runId' => $this->runId];
    }
}
