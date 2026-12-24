<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a restart of Docker with another amount of memory stands.
 */
enum DockerResizeStep: string
{
    use ComparesSelf;
    case Agents = 'agents';
    case Docker = 'docker';
    case Journal = 'journal';

    /**
     * Where the step stands among them, counting from 1.
     */
    public function number(): int
    {
        return match ($this) {
            self::Agents => 1,
            self::Docker => 2,
            self::Journal => 3,
        };
    }

    /**
     * The step as a user reads it in a line.
     */
    public function label(): string
    {
        return match ($this) {
            self::Agents => __('core.engine.updates.docker_resize_step.label.agents'),
            self::Docker => __('core.engine.updates.docker_resize_step.label.docker'),
            self::Journal => __('core.engine.updates.docker_resize_step.label.journal'),
        };
    }
}
