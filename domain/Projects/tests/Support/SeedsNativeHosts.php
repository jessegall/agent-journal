<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Projects\Enums\FolderMode;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\ProjectFolderSource;
use PhpOption\None;
use PhpOption\Some;

/**
 * Seeds a host agent with a ready checkout of a project's own folder and a run of its program mounted there, for the
 * native children its program starts.
 */
trait SeedsNativeHosts
{
    use EndsStorageWork;
    use RecordsNativeChildren;
    use SeedsStorage;

    /**
     * A host agent with a ready checkout of the project's own folder.
     *
     * @return array{AgentResource, ProjectCheckout}
     */
    private function hostWithCheckout(): array
    {
        $this->actor();

        $host = $this->host();
        $hostActor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $project = $this->readyProject();
        $data = CreateProjectCheckoutData::from(['mode' => FolderMode::ProjectFolder]);
        $command = new CreateProjectCheckoutCommand($project->id, $data, None::create());
        $created = $this->asActor($hostActor, fn () => $this->dispatch($command));
        $checkout = Project::query()->findOrFail($project->id)->getCheckout($created->id);
        $prepared = PreparedCheckoutData::from(['commit' => str_repeat('a', 40), 'branch' => 'main']);

        $this->confirmCheckout($checkout, $prepared);

        return [$host, $checkout->fresh()];
    }

    /**
     * The id of a run of the host's program mounted in the project folder.
     */
    private function mountedRunOf(AgentResource $host, string $program): string
    {
        return $this->runOf($host->actorId, $program, new Some(ProjectFolderSource::FOLDER));
    }
}
