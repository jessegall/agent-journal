<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Waits;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Tasks\Commands\ClaimTaskWaits\ClaimTaskWaitsCommand;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Illuminate\Database\Eloquent\Collection;

/**
 * Takes the unmet waits of one type that were looked at longest ago.
 */
final readonly class DueWaitClaimer
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Claims up to the limit of them, each with its task; one another round claimed first is left out.
     *
     * @param  string  $type
     * @param  int  $limit
     * @return Collection<int, TaskWait>
     */
    public function claim(string $type, int $limit): Collection
    {
        $waits = TaskWait::queryUnder(Task::query())->where('type', $type)->where('is_met', false)
            ->orderBy('updated_at')->orderBy('id')->limit($limit)->with('root')->get();

        $seenAt = [];

        foreach ($waits as $wait) {
            $seenAt[$wait->id] = $wait->updated_at->toImmutable();
        }

        $claimedIds = $this->commands->dispatch(new ClaimTaskWaitsCommand($seenAt));

        return $waits->only($claimedIds);
    }
}
