<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Str;

/**
 * Says what a terminal that is late with the newer files of the journal waits for.
 */
#[Scoped]
final readonly class LateUpdateText
{
    /**
     * The most characters of a task's description that are named.
     */
    private const int NAME_LENGTH_LIMIT = 40;

    public function __construct(private DriverRunStore $runs, private ActorResolver $actors) {}

    /**
     * The line for the terminal of the chat, which stands as the state says.
     */
    public function of(TerminalChat $chat, TerminalUpdateData $state): string
    {
        if ($state->needsUpdate) {
            return __('terminals.chat_notice.still_downloading');
        }

        $run = $chat->driverRun;

        if ($run->turn()->isOpen()) {
            return __('terminals.chat_notice.restarts_after_turn');
        }

        if ($run->hasNativeAtWork()) {
            $name = $this->nativeNameOf($run->id)->getOrElse(__('terminals.chat_notice.a_subagent'));

            return __('terminals.chat_notice.restarts_after', ['work' => $name]);
        }

        foreach ($run->turn()->tasksAtWork() as $task) {
            if (! $task->isMonitor) {
                $work = Str::limit(Str::squish($task->description), self::NAME_LENGTH_LIMIT);

                return __('terminals.chat_notice.restarts_after', ['work' => $work]);
            }
        }

        return __('terminals.chat_notice.restarts_when_untyped');
    }

    /**
     * The name of a native agent at work inside the run; none when the journal knows none.
     *
     * @param  string  $runId
     * @return Option<string>
     */
    private function nativeNameOf(string $runId): Option
    {
        return Option::fromValue($this->runs->findMany(DriverRunFilters::inHostRun($runId)->open())
            ->first(static fn (DriverRunContract $run): bool => $run->id !== $runId))
            ->map(fn (DriverRunContract $run): string => $this->actors->actorOf($run->actorId)->name());
    }
}
