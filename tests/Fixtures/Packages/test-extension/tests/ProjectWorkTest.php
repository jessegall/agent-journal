<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\StorageOperationType;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Events\ProjectGivenToChat;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\TestExtension\Support\ProjectWork;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectWork::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class ProjectWorkTest extends EngineTestCase
{
    use PreparesCheckouts;
    use RecordsNativeChildren;
    use SeedsAccounts;
    use SeedsStorage;

    public function test_an_extension_makes_a_project_with_a_new_repository(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $project = $this->app->make(ProjectWork::class)->startRepository('Tickets');

        $made = Project::query()->whereKey($project->id)->sole();

        $this->assertSame(StorageOperationType::PrepareRepository, $made->allOperations()->sole()->type);
    }

    public function test_a_name_that_is_too_long_is_refused_and_no_project_is_made(): void
    {
        $this->actor();

        $work = $this->app->make(ProjectWork::class);
        $name = str_repeat('a', CreateProjectData::NAME_LIMIT + 1);

        $this->assertThrows(fn (): mixed => $work->startRepository($name), ValidationException::class);
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_an_agent_started_without_a_project_gets_a_copy_it_works_in_from_its_next_turn_on(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $accountId = $this->codexAccount('Work');
        $models = new CodexAccountProvider()->models();
        $model = $models->everyday()->key();
        $effort = $models->lowestEffort()->key();
        $chat = $this->app->make(ChatApi::class)->createChat($accountId, 'Talk', $model, $effort);
        $agent = $this->app->make(ActorResolver::class)->actorOf($chat->agentActorId);
        $folders = $this->app->make(WorkingFolderReader::class);
        $projects = $this->app->make(ProjectsApi::class);

        Queue::fake([PrepareProjectCheckout::class]);

        $this->assertSame(Projects\WorkingFolderReader::SCRATCH_FOLDER, $folders->folderOf($agent)->path);

        $sameTurn = $this->runOf($chat->agentActorId, 'codex', type: DriverRunType::Turn);
        $created = $this->app->make(ProjectWork::class)->addProject($chat->agentActorId, $project->id, $chat->inbox->id);
        $checkout = $project->getCheckout($created->id);
        $docker->output = "commit 0123456789abcdef0123456789abcdef01234567\nbranch journal/copy\n";

        $this->app->call(new PrepareProjectCheckout($project->id, $checkout->operation_id)->handle(...));

        $folder = $folders->folderOf($agent);

        $this->assertNotSame(Projects\WorkingFolderReader::SCRATCH_FOLDER, $folder->path);
        $this->assertSame(new Some($checkout->fresh()->mountKey())->get(), $folder->key->get());

        $early = $this->childFolder($projects, $sameTurn);
        $next = $this->runOf($chat->agentActorId, 'claude', new Some($folder->path), $folder->key, DriverRunType::Turn);
        $later = $this->childFolder($projects, $next);

        $this->assertTrue($early->isEmpty());
        $this->assertSame($project->id, $later->get()->projectId);
        $this->assertSame($checkout->storage_id, $later->get()->storageId);
    }

    public function test_an_agent_cannot_give_a_chat_a_project(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $agent = $this->agentActor();
        $projects = $this->app->make(ProjectsApi::class);

        $this->recordEvents();

        $this->asActor($agent, fn () => $projects->giveToChat($project->id, 'the chat'));

        $this->assertNotRaised(ProjectGivenToChat::class);

        $projects->giveToChat($project->id, 'the chat');

        $this->assertRaised(ProjectGivenToChat::class);
    }

    public function test_a_folder_of_a_project_whose_files_are_being_made_waits_for_them(): void
    {
        $this->actor();

        $this->agentsDocker();

        Queue::fake([PrepareProjectRepository::class]);

        $projects = $this->app->make(ProjectsApi::class);
        $project = $projects->startRepository('Empty');

        $checkout = $projects->createCheckout($project->id, FolderMode::Worktree);

        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }

    public function test_two_chats_get_separate_copies_and_an_extension_can_read_and_end_one(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $accountId = $this->codexAccount('Work');
        $models = new CodexAccountProvider()->models();
        $model = $models->everyday()->key();
        $effort = $models->lowestEffort()->key();
        $work = $this->app->make(ProjectWork::class);

        Queue::fake([PrepareProjectCheckout::class, RemoveAbandonedWorktree::class]);

        $first = $work->start($accountId, $project->id, $model, $effort);
        $second = $work->start($accountId, $project->id, $model, $effort);
        $one = $work->checkoutOf($first);
        $two = $work->checkoutOf($second);

        $this->assertSame(ProjectCheckoutStatus::Preparing, $one->status);

        $firstCheckout = $project->getCheckout($one->id);
        $secondCheckout = $project->getCheckout($two->id);
        $this->assertNotSame($firstCheckout->storage_id, $secondCheckout->storage_id);

        foreach ([$firstCheckout, $secondCheckout] as $checkout) {
            $branch = "journal/{$project->number}/{$checkout->storage_id}";
            $docker->output = 'commit '.self::COMMIT."\nbranch {$branch}\nsize 4096\n";

            $this->runJob($project, $checkout);
        }

        $one = $work->checkoutOf($first);
        $two = $work->checkoutOf($second);
        $this->assertSame(ProjectCheckoutStatus::Ready, $one->status);
        $this->assertSame(ProjectCheckoutStatus::Ready, $two->status);
        $this->assertNotSame($one->branch->get(), $two->branch->get());

        $ended = $work->end($one);

        $this->assertSame(ProjectCheckoutStatus::Ended, $ended->status);
        $this->assertSame(ProjectCheckoutStatus::Ended, $work->checkoutOf($first)->status);
        $this->assertSame($one->branch->get(), $ended->branch->get());
        $this->assertSame(ProjectCheckoutStatus::Ready, $work->checkoutOf($second)->status);
        Queue::assertPushed(RemoveAbandonedWorktree::class);
    }

    public function test_a_separate_copy_requires_a_project(): void
    {
        $this->actor();

        $accountId = $this->codexAccount('Work');
        $models = new CodexAccountProvider()->models();
        $workspace = new Some(WorkspaceMode::Worktree);
        $chats = $this->domain(ChatApi::class);

        $this->assertThrows(
            fn (): mixed => $chats->createChat(
                $accountId,
                'Review changes',
                $models->everyday()->key(),
                $models->lowestEffort()->key(),
                workspace: $workspace,
            ),
            ChatStartRefused::class,
        );

        $this->assertDatabaseCount('inboxes', 0);
    }

    /**
     * The folder a child agent that only reads gets from the run.
     *
     * @return Option<ProjectCheckoutContract>
     */
    private function childFolder(ProjectsApi $projects, string $runId): Option
    {
        $child = $this->agentActor();
        $inbox = $this->openInbox('Child', [$child]);

        return $projects->startCheckout($runId, $child->actorId(), $inbox->id, WorkspaceMode::Direct);
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
