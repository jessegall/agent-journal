<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\ServedEnvironment as ServedEnvironmentContract;

/**
 * The environment a request serves: every request serves the installation's own project, which names no environment
 * of its own.
 */
final readonly class ServedEnvironment implements ServedEnvironmentContract
{
    public function environmentIds(): array
    {
        return [];
    }

    public function environmentId(): string|null
    {
        return null;
    }
}
