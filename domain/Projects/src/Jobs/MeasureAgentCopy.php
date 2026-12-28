<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\MeasuredCopies;
use Domain\Projects\Support\StorageContentsReader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Measures how much room the worktrees of one agent take. One that cannot be read holds up no other agent.
 */
final class MeasureAgentCopy implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'long';

    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 1830;

    public function __construct(public readonly string $actorId) {}

    /**
     * One measurement of the same agent at a time.
     */
    public function uniqueId(): string
    {
        return $this->actorId;
    }

    /**
     * Records how many bytes the worktrees take together.
     */
    public function handle(StorageContentsReader $reader, MeasuredCopies $measured): void
    {
        $worktrees = ProjectCheckout::query()->forActor($this->actorId)->agentWorktrees()->notEnded();

        $bytes = $worktrees->with('storage')->get()->sum(
            static fn (ProjectCheckout $checkout): int => $reader->worktreeSizeOf($checkout->storage->asResource()),
        );

        $measured->record($this->actorId, (int) $bytes);
    }
}
