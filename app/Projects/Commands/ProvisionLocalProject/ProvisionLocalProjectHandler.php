<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

#[RunContext(CommandEntry::HostControl, 'projects local-provision')]

/**
 * Creates the local project once; running it again for the same key changes nothing.
 */
final readonly class ProvisionLocalProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectResolver<Collection<int, Project>>  $projects
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProjectResolver::WITH_KEY)]
        private ProjectResolver $projects,

    ) {}

    public function handle(ProvisionLocalProjectCommand $command): void
    {
        if ($this->projects->exists()) {
            return;
        }

        Project::create($command->key, $command->label);
    }
}
