<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The parts an agent's instructions stand in, in their order.
 */
enum InstructionSection: int
{
    use ComparesSelf;
    case Journal = 1;
    case Domain = 2;
    case User = 3;
    case Brief = 4;
    case Project = 5;

    /**
     * Where a piece of this part comes from, as a preview names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Journal => __('core.instructions.section.journal'),
            self::Domain => __('core.instructions.section.domain'),
            self::User => __('core.instructions.section.user'),
            self::Brief => __('core.instructions.section.brief'),
            self::Project => __('core.instructions.section.project'),
        };
    }
}
