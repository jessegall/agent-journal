<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Enums\WorkspaceMode;
use Domain\Projects\Jobs\PrepareProjectCheckout;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\SeedsStorage;
use Domain\TestExtension\Support\ProjectWork;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectWork::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class ProjectWorkTest extends EngineTestCase
{
    use PreparesCheckouts;
    use SeedsAccounts;
    use SeedsStorage;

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

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
