<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Option;
use App\Engine\Shell\Data\QueuedAgentData;
use App\Engine\Shell\Data\RunningProcessData;
use Domain\Core\Agents\Models\Agent;

/**
 * Writes the warning to a main agent that its agents wait in line for a place to run a process.
 */
final readonly class ProcessLinePrompt
{
    public function __construct(private ActorNameReader $names, private MainAgentReader $mainAgents) {}

    /**
     * Who waits, what holds each place on a line of its own, and what the agent can do.
     *
     * @param  string  $mainActorId
     * @param  int  $minutes
     * @param  list<QueuedAgentData>  $waiting
     * @param  list<RunningProcessData>  $running
     * @return string
     */
    public function promptOf(string $mainActorId, int $minutes, array $waiting, array $running): string
    {
        $warning = __('agents.prompts.process_line', [
            'minutes' => $minutes,
            'agents' => implode(', ', array_map($this->waitPromptOf(...), $waiting)),
        ]);

        $holders = array_map(
            fn (RunningProcessData $process): string => $this->holderPromptOf($mainActorId, $process),
            $running,
        );

        return implode("\n", [$warning, ...$holders, __('agents.prompts.process_line.choices')]);
    }

    /**
     * The name of an agent that waits, with how long it does.
     */
    private function waitPromptOf(QueuedAgentData $waiting): string
    {
        return __('agents.prompts.process_line.agent', [
            'name' => $this->nameOf($waiting),
            'minutes' => $waiting->minutesWaiting,
        ]);
    }

    /**
     * The name of the agent, or of the native child of it that waits.
     */
    private function nameOf(QueuedAgentData $waiting): string
    {
        return $waiting->nativeSubagentKey
            ->flatMap(static fn (string $key): Option => self::nativeChildNameOf($waiting->actorId, $key))
            ->getOrElse($this->names->nameOf($waiting->actorId));
    }

    /**
     * The name of the native child of the actor's agent; none for one the journal does not know.
     *
     * @param  string  $actorId
     * @param  string  $nativeKey
     * @return Option<string>
     */
    private static function nativeChildNameOf(string $actorId, string $nativeKey): Option
    {
        return Agent::query()->forActorId($actorId)->option()
            ->flatMap(static fn (Agent $host): Option => Agent::query()->nativeChildOf($host, $nativeKey)->option())
            ->map(static fn (Agent $child): string => $child->name);
    }

    /**
     * What a process that holds a place does; what it printed stays out for one of another chat.
     */
    private function holderPromptOf(string $mainActorId, RunningProcessData $process): string
    {
        $values = [
            'name' => $process->name,
            'process' => $process->processId,
            'agent' => $this->names->nameOf($process->actorId),
            'minutes' => $process->activity->minutesRunning,
            'processor' => ProcessActivityPrompt::processorPromptOf($process->activity->processorUse),
        ];

        if ($this->mainAgents->mainActorIdOf($process->actorId)->select($mainActorId)->isEmpty()) {
            return __('agents.prompts.process_line.holder_elsewhere', $values);
        }

        $holder = __('agents.prompts.process_line.holder', [
            ...$values,
            'output' => ProcessActivityPrompt::outputPromptOf($process->activity),
        ]);

        return $process->lastLine
            ->map(static fn (string $line): string => $holder.__('agents.prompts.process_line.last', ['line' => $line]))
            ->getOrElse($holder);
    }
}
