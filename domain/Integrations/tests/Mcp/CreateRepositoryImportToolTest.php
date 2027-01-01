<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Jobs\CheckRepositoryImport;
use Domain\Integrations\Mcp\Tools\CreateRepositoryImportTool;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Projects\Jobs\PrepareProjectVolume;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateRepositoryImportTool::class)]
final class CreateRepositoryImportToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    /**
     * Whether each message written was written for a user.
     *
     * @var list<bool>
     */
    private array $standIns = [];

    public function test_an_agent_imports_with_the_account_of_the_user_its_chat_is_for(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $user = $this->actor();
        $agent = $this->agentActor();
        $account = $this->openEverywhere($this->connectedAccount($user));

        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent]);

        $this->workInRun($agent, $chat->id);

        $this->asActor($agent, fn () => JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
        ])->assertHasNoErrors());

        $this->assertDatabaseHas('repository_imports', ['account_id' => $account->id]);
    }

    public function test_the_account_of_another_user_is_refused_like_one_that_does_not_exist(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $user = $this->actor();
        $agent = $this->agentActor();
        $stranger = $this->newActor();
        $strangersAccount = $this->connectedAccount($stranger);
        $missingId = Str::lower((string) Str::ulid());

        $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent, $stranger]);

        foreach ([$strangersAccount->id, $missingId] as $accountId) {
            $this->asActor($agent, fn () => JournalServer::tool(CreateRepositoryImportTool::class, [
                'account' => $accountId,
                'repository' => self::READABLE_REPOSITORY,
            ])->assertHasErrors([__('core.policy.unavailable')]));
        }

        $this->assertDatabaseEmpty('repository_imports');

        Bus::assertNotDispatched(PrepareProjectVolume::class);
    }

    public function test_the_agent_is_answered_at_once_and_written_the_outcome(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $user = $this->actor();
        $agent = $this->agentActor();
        $account = $this->openEverywhere($this->connectedAccount($user));

        $chat = $this->domain(InboxesApi::class)->createFor($user, 'Garden', [$user, $agent]);

        $this->workInRun($agent, $chat->id);

        Queue::fake([CheckRepositoryImport::class]);

        $this->asActor($agent, fn () => JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'branch' => 'gone',
        ])->assertHasNoErrors()->assertSee(__('integrations.mcp.tools.create_repository_import.answer')));

        $import = RepositoryImport::query()->firstOrFail();

        Event::listen(MessageCreated::class, $this->noteStandIn(...));
        $this->app->call([new CheckRepositoryImport($import->id), 'handle']);

        $this->assertSame([true], $this->standIns);

        $reason = CheckRefusal::BranchGone->words(self::READABLE_REPOSITORY, new Some('gone'));

        $line = __('integrations.import_message.refused', [
            'repository' => self::READABLE_REPOSITORY,
            'reason' => $reason,
        ]);

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($chat->id)->last(5));

        $this->assertSame([$line], $messages->map(static fn (object $message): string => $message->body)->values()->all());
    }

    public function test_a_named_branch_is_the_one_that_is_cloned(): void
    {
        Bus::fake();
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->actor());

        JournalServer::tool(CreateRepositoryImportTool::class, [
            'account' => $account->id,
            'repository' => self::READABLE_REPOSITORY,
            'branch' => self::SECOND_BRANCH,
        ])->assertHasNoErrors();

        $this->app->call([new CheckRepositoryImport(RepositoryImport::query()->firstOrFail()->id), 'handle']);

        $this->assertDatabaseHas('repository_imports', [
            'account_id' => $account->id,
            'branch' => self::SECOND_BRANCH,
            'commit' => self::SECOND_COMMIT,
        ]);

        Bus::assertDispatched(PrepareProjectVolume::class);
    }

    /**
     * Notes whether a message was written in the name of a user who did not write it.
     */
    private function noteStandIn(MessageCreated $event): void
    {
        $this->standIns[] = $event->isStandIn;
    }
}
