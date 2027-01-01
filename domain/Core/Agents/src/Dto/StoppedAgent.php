<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\StoppedReason;

/**
 * A child agent that is not at work and still waits for the agent that started it.
 */
final class StoppedAgent extends JournalDto
{
    /**
     * @param  string  $agentId
     * @param  string  $name
     * @param  Option<string>  $role
     * @param  string  $inboxId  the inbox of its work
     * @param  string  $reason
     */
    public function __construct(
        public readonly string $agentId,
        public readonly string $name,
        public readonly Option $role,
        public readonly string $inboxId,
        public readonly string $reason,
    ) {}

    /**
     * Its name with why it stopped, as an agent reads it.
     */
    public function prompt(): string
    {
        return __('agents.prompts.stopped_agent', [
            'name' => $this->name,
            'reason' => $this->reasonPrompt(),
        ]);
    }

    /**
     * The words for the recorded retirement blockers.
     */
    public function reasonPrompt(): string
    {
        $reasons = array_map(StoppedReason::from(...), explode(',', $this->reason));

        return implode(', ', array_map(static fn (StoppedReason $reason): string => $reason->prompt(), $reasons));
    }
}
