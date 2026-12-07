<?php

declare(strict_types=1);

namespace App\Projects\Commands\ProvisionLocalProject;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(Project::class, new PredicateScope('withKey', new Bind('key')))]

// ----------[ Attributes ]----------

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

        #[Resolve(Resolve::COLLECTION)]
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
