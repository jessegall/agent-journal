<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Dto\ContainerStart;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Commands\CreateProjectCheckout\CreateProjectCheckoutCommand;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Tests\Support\EngineTestCase;

/**
 * Prepares checkouts of a project whose repository the journal keeps, on a Docker that only looks on.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait PreparesCheckouts
{
    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    /**
     * A project whose repository the journal cloned from GitHub into a volume of its own.
     */
    private function clonedProject(): Project
    {
        $project = $this->linkedProject('https://github.com/octo-test/atlas.git');

        Queue::fake([PrepareProjectRepository::class]);

        $this->dispatch(new CloneProjectRepositoryCommand($project->id, CloneProjectRepositoryData::new('version-6')));

        $preparation = new PrepareProjectRepository($project->id, $project->allOperations()->sole()->id);

        $this->app->make(Dispatcher::class)->dispatchSync($preparation);

        return $project->fresh();
    }

    /**
     * What each container was started for.
     *
     * @param  list<ContainerStart>  $started
     * @return list<string>
     */
    private static function modesOf(array $started): array
    {
        return array_map(
            static fn (ContainerStart $container): string => $container->environment->valueOf('MODE')->get(),
            $started,
        );
    }

    /**
     * The acting actor's checkout of the project, waiting for its job.
     */
    private function createCheckoutFor(Project $project, FolderMode $mode): ProjectCheckout
    {
        $data = CreateProjectCheckoutData::new($mode);
        $created = $this->dispatch(new CreateProjectCheckoutCommand($project->id, $data));

        return $project->getCheckout($created->id);
    }

    /**
     * Runs the job of the checkout's operation.
     */
    private function runJob(Project $project, ProjectCheckout $checkout): void
    {
        $job = new PrepareProjectCheckout($project->id, $checkout->operation_id);

        $this->app->call($job->handle(...));
    }
}
