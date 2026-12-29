<?php

declare(strict_types=1);

namespace App\Engine\Health\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the memory in use belongs to.
 */
enum MemoryGroup: string
{
    use ComparesSelf;
    case Journal = 'journal';
    case Agents = 'agents';
    case Tests = 'tests';
    case Projects = 'projects';
    case Other = 'other';

    /**
     * The group in a word or two.
     */
    public function label(): string
    {
        return match ($this) {
            self::Journal => __('core.engine.health.memory_group.journal'),
            self::Agents => __('core.engine.health.memory_group.agents'),
            self::Tests => __('core.engine.health.memory_group.tests'),
            self::Projects => __('core.engine.health.memory_group.projects'),
            self::Other => __('core.engine.health.memory_group.other'),
        };
    }
}
