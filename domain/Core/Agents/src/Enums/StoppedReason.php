<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

/**
 * Why a child agent that is not at work still waits for the agent that started it.
 */
enum StoppedReason: string
{
    case Question = 'question';
    case Done = 'done';
    case DoneWithoutReport = 'done_without_report';
    case Stopped = 'stopped';

    /**
     * The words an agent reads for the reason.
     */
    public function prompt(): string
    {
        return match ($this) {
            self::Question => __('agents.prompts.stopped_agent.question'),
            self::Done => __('agents.prompts.stopped_agent.done'),
            self::DoneWithoutReport => __('agents.prompts.stopped_agent.done_without_report'),
            self::Stopped => __('agents.prompts.stopped_agent.stopped'),
        };
    }
}
