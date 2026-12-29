<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Why a process was stopped before its command ended by itself.
 */
enum StopReason: string
{
    use ComparesSelf;

    case Requested = 'requested';
    case AllRequested = 'all-requested';
    case Unanswered = 'unanswered';
    case Idle = 'idle';
    case RunEnded = 'run-ended';
    case ContainerGone = 'container-gone';
    case AgentStopped = 'agent-stopped';
    case AgentDeleted = 'agent-deleted';
    case Driver = 'driver';
    case CleanedUp = 'cleaned-up';
    case EndedWhileAway = 'ended-while-away';

    /**
     * Whether somebody requested the stop, of this process or of all of its agent.
     */
    public function isRequested(): bool
    {
        return in_array($this, [self::Requested, self::AllRequested], strict: true);
    }

    /**
     * Whether the stop is one of several of an agent, sent for one that may have ended meanwhile.
     */
    public function isOfSeveral(): bool
    {
        return in_array($this, [self::AllRequested, self::CleanedUp, self::EndedWhileAway], strict: true);
    }

    /**
     * The reason in a few words.
     *
     * @param  int  $idleMinutes  how long it did nothing, for one that was idle
     * @param  Option<string>  $stopperName  who stopped it, for one that was requested
     * @return string
     */
    public function label(int $idleMinutes, Option $stopperName = new None()): string
    {
        return match ($this) {
            self::Requested, self::AllRequested => self::requestedLabel($stopperName),
            self::Unanswered => __('core.engine.shell.stop_reason.unanswered'),
            self::Idle => __('core.engine.shell.stop_reason.idle', ['minutes' => $idleMinutes]),
            self::RunEnded => __('core.engine.shell.stop_reason.run_ended'),
            self::ContainerGone => __('core.engine.shell.stop_reason.container_gone'),
            self::AgentStopped => __('core.engine.shell.stop_reason.agent_stopped'),
            self::AgentDeleted => __('core.engine.shell.stop_reason.agent_deleted'),
            self::Driver => __('core.engine.shell.stop_reason.driver'),
            self::CleanedUp => __('core.engine.shell.stop_reason.cleaned_up'),
            self::EndedWhileAway => __('core.engine.shell.stop_reason.ended_while_away'),
        };
    }

    /**
     * That somebody stopped it, by name when that is known.
     *
     * @param  Option<string>  $stopperName
     * @return string
     */
    private static function requestedLabel(Option $stopperName = new None()): string
    {
        return $stopperName
            ->map(static fn (string $name): string => __('core.engine.shell.stop_reason.requested', ['name' => $name]))
            ->getOrElse(__('core.engine.shell.process_observation.stopped'));
    }
}
