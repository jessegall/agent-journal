<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use Spatie\LaravelData\Data;

/**
 * Whether one agent's selection holds a skill, with the reason when it does not, and the agent's whole selection.
 *
 * @deprecated
 */
final class SkillAgentSelection extends Data
{
    /**
     * @param  list<string>  $selection
     */
    public function __construct(
        public readonly string $key,
        public readonly string $agent,
        public readonly bool $isSelected,
        public readonly string $reason,
        public readonly array $selection,
        public readonly string $digest,
    ) {}

    /**
     * The answer as the console prints it.
     */
    public function summary(): string
    {
        $outcome = $this->isSelected ? 'selected' : "not selected ({$this->reason})";
        $selection = $this->selection();

        return "Skill {$this->key} for agent {$this->agent}: {$outcome}\nSelected for this agent: {$selection}";
    }

    private function selection(): string
    {
        if (! $this->hasSelection()) {
            return 'none';
        }

        return implode(', ', $this->selection);
    }

    /** @phpstan-assert-if-true !array{} $this->selection */
    private function hasSelection(): bool
    {
        return $this->selection !== [];
    }
}
