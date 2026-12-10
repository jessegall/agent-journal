<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * A setting of a running agent whose change restarts it, so its next run works with the new value.
 *
 * @deprecated
 */
enum RestartSetting: string
{
    case Projects = 'projects';
    case Model = 'model';
    case Effort = 'effort';

    public function label(): string
    {
        return match ($this) {
            self::Projects => 'projects',
            self::Model => 'model',
            self::Effort => 'effort',
        };
    }
}
