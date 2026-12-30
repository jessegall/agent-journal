<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Options\Some;
use App\Engine\Shell\Models\Process;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Names the commands of agents that run now, the oldest first, with the agent each belongs to.
 */
final readonly class RunningCommandReader
{
    /**
     * How many commands a measure names.
     */
    private const int NAMED_LIMIT = 3;

    /**
     * The most characters of a command that are shown.
     */
    private const int NAME_CHARACTER_LIMIT = 60;

    public function __construct(private ActorNameReader $names) {}

    /**
     * The commands that hold a place in the line, each with how long it runs.
     *
     * @return list<HealthCauseData>
     */
    public function causes(): array
    {
        $processes = $this->oldest(self::NAMED_LIMIT);
        $names = $this->names->namesOfOwnersOrGone($processes);

        return $processes->map($this->causeOf(?, $names))->values()->all();
    }

    /**
     * The command that runs longest and its agent, as facts by their label; none while no command runs.
     *
     * @return array<string, string>
     */
    public function factsOfOldest(): array
    {
        foreach ($this->oldest(1) as $process) {
            return [
                __('core.engine.health.fact.command') => self::nameOf($process),
                __('core.engine.health.fact.agent') => $this->names->nameOrGone($process->actor_id),
            ];
        }

        return [];
    }

    /**
     * The commands that hold a place, the oldest first.
     *
     * @param  int  $limit
     * @return Collection<int, Process>
     */
    private function oldest(int $limit): Collection
    {
        return Process::query()->usingQueueSlot()->oldest('id')->limit($limit)->get();
    }

    /**
     * The command as what others wait for, with the name of its actor.
     *
     * @param  Process  $process
     * @param  array<string, string>  $names  by the id of the actor
     * @return HealthCauseData
     */
    private function causeOf(Process $process, array $names): HealthCauseData
    {
        $runsFor = HealthUnit::Seconds->write($process->minutesRunning() * 60);
        $facts = [__('core.engine.health.fact.agent') => $names[$process->actor_id]];

        return HealthCauseData::of(self::nameOf($process), $runsFor, $facts, new Some(route('settings.processes')));
    }

    /**
     * The name the command shows by, shortened.
     */
    private static function nameOf(Process $process): string
    {
        return Str::limit($process->shownName(), self::NAME_CHARACTER_LIMIT);
    }
}
