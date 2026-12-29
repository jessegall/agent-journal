<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Events\BackgroundProcessEnded;
use Domain\Core\Agents\Events\AgentProcessesStopped;

/**
 * Writes the notice to an agent that a background command of it ended: with which code, or who stopped it and why.
 * There is none for an end the agent brought about itself, or that its driver reports.
 */
final readonly class ProcessEndPrompt
{
    /**
     * The code a program ends with when it was killed, as happens to one that needs more memory than it may use.
     */
    private const int KILLED_EXIT_CODE = 137;

    public function __construct(private ActorNameReader $names) {}

    /**
     * The notice of the end; none for a stop by the agent itself or work of the journal that it does not wait for, for a
     * stop of several of its processes at once, and for an end its driver reports.
     *
     * @param  BackgroundProcessEnded  $event
     * @param  bool  $isWaitedFor  whether the agent goes on only after this end
     * @return Option<string>
     */
    public function promptOf(BackgroundProcessEnded $event, bool $isWaitedFor): Option
    {
        if (! self::needsNotice($event, $isWaitedFor)) {
            return new None();
        }

        $notice = $this->endPromptOf($event);

        foreach ($event->lastLines as $lines) {
            return new Some($notice."\n\n".__('agents.prompts.process_last_lines', ['lines' => $lines]));
        }

        return new Some($notice);
    }

    /**
     * Whether the agent needs a notice of the end to go on, or to learn why its command was stopped.
     */
    private static function needsNotice(BackgroundProcessEnded $event, bool $isWaitedFor): bool
    {
        if ($event->stopReason->filter(static fn (StopReason $reason): bool => $reason->isOfSeveral())->isDefined()) {
            return false;
        }

        if ($event->isJournalWork || $event->stopperActorId->select($event->actorId)->isDefined()) {
            return $isWaitedFor;
        }

        return ! self::isReportedByDriver($event);
    }

    /**
     * The notice that somebody stopped all processes of the agent.
     */
    public function promptOfAll(AgentProcessesStopped $event): string
    {
        return __('agents.prompts.process_stopped.together', [
            'stopper' => $this->names->nameOf($event->stopperActorId),
            'processes' => implode(', ', $event->labels),
        ]);
    }

    /**
     * Whether the report of the driver is enough for the agent; it holds no reason when the journal or somebody else
     * stopped the command.
     */
    private static function isReportedByDriver(BackgroundProcessEnded $event): bool
    {
        $isStoppedByOthers = $event->stopReason
            ->filterNot(static fn (StopReason $reason): bool => $reason->is(StopReason::Driver))
            ->isDefined();

        return $event->isReportedByDriver && ! $isStoppedByOthers;
    }

    /**
     * The notice of how the command ended.
     */
    private function endPromptOf(BackgroundProcessEnded $event): string
    {
        $values = [
            'name' => $event->name,
            'process' => $event->number->getOrElse($event->processId),
        ];

        if ($event->exitCode->select(self::KILLED_EXIT_CODE)->isDefined()) {
            return __('agents.prompts.process_killed', $values);
        }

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
            StopReason::AgentStopped => __('agents.prompts.process_stopped.agent_stopped', $values),
            StopReason::ContainerGone => __('agents.prompts.process_stopped.container_gone', $values),
            StopReason::Driver => __('agents.prompts.process_stopped.driver', $values),
            StopReason::AllRequested,
            StopReason::AgentDeleted,
            StopReason::CleanedUp,
            StopReason::EndedWhileAway => __('agents.prompts.process_stopped', $values),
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
