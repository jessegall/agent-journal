<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessEnded;

/**
 * Writes the notice to an agent that a background command of it ended: with which code, or who stopped it and why.
 */
final readonly class ProcessEndPrompt
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The notice of the end.
     */
    public function promptOf(BackgroundProcessEnded $event): string
    {
        $values = [
            'name' => $event->name,
            'process' => $event->number->getOrElse($event->processId),
        ];

        foreach ($event->exitCode as $code) {
            return __('agents.prompts.process_ended', [
                ...$values,
                'code' => $code,
            ]);
        }

        if ($event->isEndUnknown) {
            return __('agents.prompts.process_unreachable', $values);
        }

        foreach ($event->stopReason as $reason) {
            return $this->stopPromptOf($event, $reason, $values);
        }

        return __('agents.prompts.process_ended_without_code', $values);
    }

    /**
     * The notice that the command was stopped, with who did that or why.
     *
     * @param  BackgroundProcessEnded  $event
     * @param  StopReason  $reason
     * @param  array<string, int|string>  $values
     * @return string
     */
    private function stopPromptOf(BackgroundProcessEnded $event, StopReason $reason, array $values): string
    {
        return match ($reason) {
            StopReason::Requested => $this->requestedStopPromptOf($event, $values),
            StopReason::Unanswered => __('agents.prompts.process_stopped.unanswered', $values),
            StopReason::Idle => __('agents.prompts.process_idle', [
                ...$values,
                'minutes' => $event->idleMinutes->getOrElse(0),
            ]),
            StopReason::RunEnded => __('agents.prompts.process_stopped.run_ended', $values),
            StopReason::ContainerGone => __('agents.prompts.process_stopped.container_gone', $values),
            StopReason::Driver => __('agents.prompts.process_stopped.driver', $values),
            StopReason::AgentDeleted => __('agents.prompts.process_stopped', $values),
        };
    }

    /**
     * The notice that somebody stopped the command: the agent itself, or another by name.
     *
     * @param  BackgroundProcessEnded  $event
     * @param  array<string, int|string>  $values
     * @return string
     */
    private function requestedStopPromptOf(BackgroundProcessEnded $event, array $values): string
    {
        foreach ($event->stopperActorId as $stopperId) {
            if ($stopperId === $event->actorId) {
                return __('agents.prompts.process_stopped.yourself', $values);
            }

            $stopperName = $this->names->nameOf($stopperId);

            return __('agents.prompts.process_stopped.by', [
                ...$values,
                'stopper' => $stopperName,
            ]);
        }

        return __('agents.prompts.process_stopped', $values);
    }
}
