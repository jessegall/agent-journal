<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\FakeSecretStore;
use Closure;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\IntegrationsStore;
use Domain\Integrations\Jobs\CloneRepository;
use Domain\Integrations\Resources\RepositoryImportResource;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Queue;
use Mockery;

#[Tests(CloneRepository::class)]
final class CloneRepositoryTest extends EngineTestCase
{
    use SeedsIntegrations;

    private FakeSecretStore $secrets;

    /**
     * @var list<ContainerStart>
     */
    private array $started = [];

    public function test_a_clone_that_succeeds_marks_the_import_cloned_and_makes_its_project(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'cloned']);
        $this->assertDatabaseHas('projects', ['name' => 'hello', 'folder' => $import->folder]);
    }

    public function test_the_container_gets_the_token_as_an_environment_value_and_the_folder_mounted(): void
    {
        $import = $this->waitingImport(exitCode: 0);

        $this->runJob($import);

        $this->assertCount(1, $this->started);
        $start = $this->started[0];
        $this->assertSame('fake-token-for-tests', $start->environment['GITHUB_TOKEN']);
        $this->assertSame(self::READABLE_REPOSITORY, $start->environment['REPOSITORY']);
        $this->assertSame($import->folder, $start->mounts[0]->source);
        $this->assertSame('/clone', $start->mounts[0]->target);
    }

    public function test_a_clone_that_fails_marks_the_import_failed_and_makes_no_project(): void
    {
        $import = $this->waitingImport(exitCode: 128);

        $this->runJob($import);

        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'failed']);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_an_import_that_is_no_longer_waiting_is_not_cloned_again(): void
    {
        $import = $this->waitingImport(exitCode: 0);
        $this->runJob($import);
        $this->started = [];

        $this->runJob($import);

        $this->assertSame([], $this->started);
    }

    public function test_an_unreadable_secret_fails_the_import_without_starting_a_container(): void
    {
        $import = $this->waitingImport(exitCode: 0);
        $this->secrets->erase('k2-'.str_pad('1', 26, '0', STR_PAD_LEFT));

        $this->runJob($import);

        $this->assertSame([], $this->started);
        $this->assertDatabaseHas('repository_imports', ['id' => $import->id, 'status' => 'failed']);
    }

    private function runJob(RepositoryImportResource $import): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new CloneRepository($import->id));
    }

    /**
     * A waiting import of a connected account, with a Docker whose clone ends with the exit code.
     */
    private function waitingImport(int $exitCode): RepositoryImportResource
    {
        $this->secrets = $this->fakeSecrets();
        $this->fakeGithub();
        $actor = $this->actor();
        $account = $this->connectedAccount($actor);

        Queue::fake();
        $data = new CreateRepositoryImportData(self::READABLE_REPOSITORY);
        $import = $this->domain(IntegrationsStore::class)->createImport($actor, $account->id, $data);
        $this->app->instance(DockerService::class, $this->dockerEndingWith($exitCode));

        return $import;
    }

    private function dockerEndingWith(int $exitCode): DockerService
    {
        $docker = Mockery::mock(DockerService::class);
        $docker->shouldReceive('buildImage')->with(Mockery::type(DockerImage::class));
        $docker->shouldReceive('withTemporaryContainer')->andReturnUsing(function (ContainerStart $start, Closure $work) {
            $this->started[] = $start;

            return $work(new Container('container-1', $start->name));
        });
        $docker->shouldReceive('waitForExit')->andReturn($exitCode);

        return $docker;
    }
}
