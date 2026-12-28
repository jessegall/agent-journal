<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\CloneProjectRepository\CloneProjectRepositoryCommand;
use Domain\Projects\Data\CloneProjectRepositoryData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CloneProjectRepositoryCommand::class)]
final class CloneProjectRepositoryTest extends EngineTestCase
{
    use SeedsLinks;
    use SeedsStorage;

    private const string BRANCH = 'version-6';

    public function test_agents_work_in_the_clone_and_the_folder_on_the_machine_stays_as_it_was(): void
    {
        $project = $this->linkedProject('git@github.com:octo-test/atlas.git');
        $folder = $project->getFolderStorage();
        $docker = $this->agentsDocker();

        $this->clone($project);

        $operation = $project->allOperations()->sole();

        $this->assertSame(StorageOperationType::PrepareRepository, $operation->type);
        Queue::assertPushed(PrepareProjectRepository::class, 1);

        $this->app->make(Dispatcher::class)->dispatchSync(new PrepareProjectRepository($project->id, $operation->id));

        $clones = array_values(array_filter(
            $docker->startedContainers,
            static fn ($start): bool => $start->environment->valueOf('MODE')->getOrElse('') === 'clone',
        ));

        $this->assertSame('https://github.com/octo-test/atlas.git', $clones[0]->environment->valueOf('REMOTE')->get());
        $this->assertSame(self::BRANCH, $clones[0]->environment->valueOf('BRANCH')->get());
        $this->assertSame('yes', $clones[0]->environment->valueOf('WITHOUT_PUSH')->get());

        $source = $project->fresh()->checkoutSource();

        $this->assertSame(StorageType::Volume, $source->type);
        $this->assertSame($operation->storage_id, $source->id);
        $this->assertSame(ProjectStorageStatus::NotChecked, $folder->fresh()->status);
        $this->assertSame('/Users/ada/atlas', $project->fresh()->linkedFolder()->get());
    }

    public function test_a_second_request_while_it_is_cloned_starts_no_other_clone(): void
    {
        $project = $this->linkedProject('https://github.com/octo-test/atlas.git');

        $this->agentsDocker();
        $this->clone($project);
        $this->clone($project);

        $this->assertCount(1, $project->allOperations());
        $this->assertCount(1, $project->allVolumeStorages());
    }

    public function test_a_project_with_files_on_the_server_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->expectExceptionObject(ProjectRefused::hasFiles());

        $this->clone($project);
    }

    public function test_a_branch_is_required(): void
    {
        $project = $this->linkedProject('https://github.com/octo-test/atlas.git');

        $this->expectException(ValidationException::class);

        $this->dispatch(new CloneProjectRepositoryCommand($project->id, CloneProjectRepositoryData::new(' ')));
    }

    /**
     * @param  string|Option<string>  $remote
     */
    #[DataProvider('remotesThatAreNoAddress')]
    public function test_a_folder_without_a_repository_elsewhere_is_refused(string|Option $remote): void
    {
        $project = $this->linkedProject($remote);

        $this->agentsDocker();
        $this->expectExceptionObject(ProjectRefused::noRepository());

        $this->clone($project);
    }

    /**
     * @return array<string, array{string|None}>
     */
    public static function remotesThatAreNoAddress(): array
    {
        return [
            'no remote' => [new None()],
            'a folder' => ['/Users/ada/repositories/atlas.git'],
            'a folder beside it' => ['../atlas.git'],
            'a folder as an address' => ['file:///Users/ada/atlas.git'],
        ];
    }

    #[DataProvider('remotesWithTheirAddress')]
    public function test_a_remote_is_cloned_over_https_without_a_sign_in(string $remote, string $address): void
    {
        $this->assertSame($address, $this->linkedProject($remote)->cloneAddress()->get());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function remotesWithTheirAddress(): array
    {
        return [
            'https' => ['https://example.com/ada/atlas.git', 'https://example.com/ada/atlas.git'],
            'https with a sign-in' => ['https://ada:word@example.com/ada/atlas', 'https://example.com/ada/atlas'],
            'ssh' => ['ssh://git@example.com/ada/atlas.git', 'https://example.com/ada/atlas.git'],
            'ssh with a port' => ['ssh://git@example.com:2222/ada/atlas.git', 'https://example.com/ada/atlas.git'],
            'ssh in short' => ['git@example.com:ada/atlas.git', 'https://example.com/ada/atlas.git'],
            'a number in short' => ['git@example.com:2222/atlas.git', 'https://example.com/2222/atlas.git'],
        ];
    }

    /**
     * Clones the project's repository on the branch; its job waits.
     */
    private function clone(Project $project): void
    {
        Queue::fake([PrepareProjectRepository::class]);

        $data = CloneProjectRepositoryData::new(self::BRANCH);

        $this->dispatch(new CloneProjectRepositoryCommand($project->id, $data));
    }
}
