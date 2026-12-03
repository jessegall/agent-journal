<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;

/**
 * Creates the local project once; running it again for the same key changes nothing.
 */
final readonly class ProvisionLocalProjectHandler implements CommandHandler
{
    public function handle(ProvisionLocalProjectCommand $command): void
    {
        if (Project::query()->withKey($command->key)->exists()) {
            return;
        }

        Project::create($command->key, $command->label);
    }
}
