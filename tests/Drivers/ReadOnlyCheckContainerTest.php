<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Engine\Settings\InstallationId;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Enums\CheckStatus;
use Domain\Projects\Dto\Installation;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectCheckRunner;
use Domain\Projects\Tests\Support\SeedsStorage;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A read-only check on the real Docker of this installation, run on demand with composer test:docker.
 */
#[Group('end-to-end')]
#[RequiresOptionalDomain(AutomationDomain::class)]
#[TestSubject(ProjectCheckRunner::class)]
final class ReadOnlyCheckContainerTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_read_only_check_starts_in_a_project_without_a_journal_folder(): void
    {
        $maker = $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');
        $storage = $this->volumeStorage($project);

        $this->recordReady($storage);

        $docker = $this->realDocker();
        $installation = Installation::of($this->app->make(InstallationId::class));
        $volume = $docker->ensureVolume($storage->reservation($installation));
        $this->beforeApplicationDestroyed(
            static fn () => $docker->removeVolume(new VolumeRemoval(VolumeInspectionData::from($volume))),
        );
        $target = RecordReference::to(Project::class, $project->id);

        $result = $this->app->make(ProjectCheckRunner::class)->runReadOnly($maker, $target, 'test ! -e .journal');

        $this->assertSame(CheckStatus::Passing, $result->status);
    }

    /**
     * The real Docker in place of the one that only looked on while the project was made.
     */
    private function realDocker(): DockerService
    {
        $this->app->forgetInstance(DockerService::class);
        $this->app->forgetScopedInstances();

        return $this->app->make(DockerService::class);
    }
}
