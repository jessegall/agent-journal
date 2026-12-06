<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Creates the local project once; running it again for the same key changes nothing.
 */
final readonly class ProvisionLocalProjectHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectResolver $project,

    ) {}

    public function handle(ProvisionLocalProjectCommand $command): void
    {
        if ($this->project->existsWithKey($command->key)->resolve()) {
            return;
        }

        Project::create($command->key, $command->label);
    }
}
