<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Data\BadgeData;
use Domain\Core\Agents\Contracts\AgentContract;

/**
 * Where an agent works.
 */
enum AgentLocation
{
    use ComparesSelf;

    /**
     * On the user's own machine.
     */
    case Machine;

    /**
     * In a container of the journal.
     */
    case Container;

    /**
     * Where this agent works.
     */
    public static function of(AgentContract $agent): self
    {
        if ($agent->worksInAgentContainer) {
            return self::Container;
        }

        return self::Machine;
    }

    /**
     * The words the user sees for it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Machine => __('agents.facts.local'),
            self::Container => __('agents.facts.container'),
        };
    }

    /**
     * The badge beside an agent, with a hint that says it in full.
     */
    public function badge(): BadgeData
    {
        return BadgeData::from([
            'label' => $this->label(),
            'hint' => match ($this) {
                self::Machine => __('agents.facts.local_hint'),
                self::Container => __('agents.facts.container_hint'),
            },
        ]);
    }
}
