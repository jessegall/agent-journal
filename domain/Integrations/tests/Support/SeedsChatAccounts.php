<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Resources\ChatRepositoryResource;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\EngineTestCase;

/**
 * Seeds chats of Ada, who has a GitHub account, and what a user sets in one of them for an account.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait SeedsChatAccounts
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private Actor $ada;

    private Actor $bob;

    private Actor $agent;

    private IntegrationAccount $account;

    /**
     * Ada, who is signed in, has a GitHub account; Bob has none, and an agent works for both.
     */
    private function seedAda(): void
    {
        $this->fakeSecrets();
        $this->fakeGithub();

        $this->bob = $this->newActor();
        $this->ada = $this->actor();
        $this->agent = $this->agentActor();
        $this->account = IntegrationAccount::query()->findOrFail($this->connectedAccount($this->ada)->id);
    }

    /**
     * The id of a chat of the first user, with the others and the agent.
     */
    private function chatOf(Actor ...$users): string
    {
        return $this->domain(InboxesApi::class)->createFor($users[0], 'Talk', [...$users, $this->agent])->id;
    }

    /**
     * Sets what the agents of the chat may do with the account of Ada, as Ada.
     */
    private function setIn(string $chatId, ChatAccountAccess $access): void
    {
        $command = new SetChatAccountCommand($this->account->id, SetChatAccountData::new($chatId, $access));

        $this->asActor($this->ada, fn () => $this->dispatch($command));
    }

    /**
     * Connects a new project with the account of Ada for the repository.
     */
    private function connectProject(string $repository): void
    {
        $this->connectProjectWith($this->account, $repository);
    }

    /**
     * Connects a new project with the account for the repository.
     */
    private function connectProjectWith(IntegrationAccount $account, string $repository): void
    {
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: $repository)));

        $this->seedAsCommand(fn () => ProjectGithubAccount::create($account, $project->id, $repository));
    }

    /**
     * Puts the repository on the list of the chat, as Ada.
     */
    private function listIn(string $chatId, string $repository, bool $isWholeOwner = false): ChatRepositoryResource
    {
        $data = AddChatRepositoryData::new($chatId, $repository, $isWholeOwner);

        return $this->asActor($this->ada, fn (): ChatRepositoryResource => $this->dispatch(
            new AddChatRepositoryCommand($this->account->id, $data),
        ));
    }
}
