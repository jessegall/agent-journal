<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\CreateRepositoryImport\CreateRepositoryImportCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Support\WorkAccess;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorkAccess::class)]
final class WorkAccessTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private Actor $user;

    private string $accountId = '';

    /**
     * A user with a GitHub account.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake();

        $this->fakeSecrets();
        $this->fakeGithub();
        $this->agentsDisk();

        $this->user = $this->actor();
        $this->accountId = $this->openEverywhere($this->connectedAccount($this->user))->id;
    }

    public function test_an_import_of_a_user_goes_on_with_the_account_of_the_project(): void
    {
        $this->assertSame($this->accountId, $this->permittedAccountOf($this->startImport($this->user)));
    }

    public function test_an_import_of_an_agent_stops_once_a_chat_of_its_turn_no_longer_allows_the_account(): void
    {
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $work = $inboxes->createFor($this->user, 'Work', [$this->user, $agent]);
        $shared = $inboxes->createFor($this->user, 'Shared', [$this->user, $this->newActor(), $agent]);

        $this->dispatch(new SetChatAccountCommand($this->accountId, SetChatAccountData::new($shared->id, ChatAccountAccess::All)));

        $run = $this->workInRun($agent, $work->id);
        $this->dispatch(new AddRunSubjectCommand($run->id, InboxSubject::of($shared->id)));

        $import = $this->asActor($agent, fn (): RepositoryImport => $this->startImport($agent));

        $this->assertSame($this->accountId, $this->permittedAccountOf($import));

        $this->dispatch(new SetChatAccountCommand($this->accountId, SetChatAccountData::new($shared->id, ChatAccountAccess::Off)));

        $this->assertThrows(fn () => $this->permittedAccountOf($import), IntegrationAccountRefused::class);
    }

    public function test_an_agent_imports_only_what_the_list_of_its_chat_opens(): void
    {
        $agent = $this->agentActor();
        $chat = $this->domain(InboxesApi::class)->createFor($this->user, 'Work', [$this->user, $agent]);
        $account = IntegrationAccount::query()->findOrFail($this->accountId);
        $address = RepositoryAddress::on('github.com', $this->importData()->repository)->get();

        $this->seedAsCommand(static fn () => ChatAccount::create($account, $chat->id, ChatAccountAccess::Chosen));
        $this->workInRun($agent, $chat->id);

        $this->assertThrows(fn () => $this->startImport($agent), IntegrationAccountRefused::class);

        $this->seedAsCommand(fn () => ChatRepository::create($chat->id, $this->user->actorId(), $address));

        $this->assertSame($this->accountId, $this->permittedAccountOf($this->startImport($agent)));
    }

    /**
     * An import of a repository with the account of the user, started by the actor.
     */
    private function startImport(Actor $actor): RepositoryImport
    {
        $command = new CreateRepositoryImportCommand($this->accountId, $this->importData());
        $import = $this->asActor($actor, fn (): object => $this->dispatch($command));

        return RepositoryImport::query()->findOrFail($import->id);
    }

    /**
     * The id of the account whose key the import may open now.
     */
    private function permittedAccountOf(RepositoryImport $import): string
    {
        return $this->app->make(WorkAccess::class)->permitForImport($import->refresh())->accountId;
    }
}
