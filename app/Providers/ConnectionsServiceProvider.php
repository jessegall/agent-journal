<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Values\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Concerns\LoadsCoreRoutes;
use App\Links\ProjectFileLinkRecords;
use App\Models\Projects\ProjectFile;
use App\Policies\ConnectionsPolicy;
use App\Policies\ProjectFilesPolicy;
use App\Projects\AgentProjectService;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\CurrentProject as CurrentProjectContract;
use App\Projects\Contracts\FileComments;
use App\Projects\Contracts\HeldFileVersions;
use App\Projects\Contracts\ProjectDestination as ProjectDestinationContract;
use App\Projects\Contracts\ProjectDirectory as ProjectDirectoryContract;
use App\Projects\Contracts\ProjectEdges as ProjectEdgesContract;
use App\Projects\CurrentProject;
use App\Projects\NoFileComments;
use App\Projects\NoHeldFileVersions;
use App\Projects\ProjectDestination;
use App\Projects\ProjectDirectory;
use App\Projects\ProjectEdges;
use App\Records\Contracts\RecordProviderRegistration;
use Illuminate\Support\ServiceProvider;

/**
 * Connects projects on other machines to this journal: the owner's install lines, the URL each one opens and the
 * script it serves.
 */
final class ConnectionsServiceProvider extends ServiceProvider
{
    use LoadsCoreRoutes;

    public function register(): void
    {
        $this->app->bind(ProjectDirectoryContract::class, ProjectDirectory::class);
        $this->app->bind(ProjectEdgesContract::class, ProjectEdges::class);

        // Each purpose of process the journal drives has its process driver; a test adds its mock drivers.

        $this->app->bindIf(FileComments::class, NoFileComments::class);
        $this->app->bindIf(HeldFileVersions::class, NoHeldFileVersions::class);
        $this->app->bind(CurrentProjectContract::class, CurrentProject::class);
        $this->app->bind(AgentProjects::class, AgentProjectService::class);
        $this->app->bind(ProjectDestinationContract::class, ProjectDestination::class);

    }

    public function boot(
        PolicyCatalogue $policies,
        RecordProviderRegistration $records,
    ): void {
        $policies->register('Core', new PolicyDefinition(
            ConnectionsPolicy::class,
            [AccessType::Read, AccessType::Create, AccessType::Edit],
        ));

        $policies->register('Core', new PolicyDefinition(ProjectFilesPolicy::class, [AccessType::Read]));

        $records->register(ProjectFile::linkType(), ProjectFileLinkRecords::class);

    }
}
