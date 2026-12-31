<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\GitAccountChoice;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Support\GitAccountReader;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitAccountReader::class)]
final class GitAccountReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsIntegrations;

    private Actor $ada;

    private Actor $bob;

    private Actor $agent;

    private string $accountId = '';

    /**
     * Ada has a GitHub account, Bob has none, and an agent works for both.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
        $this->fakeGithub();

        $this->bob = $this->newActor();
        $this->ada = $this->actor();
        $this->agent = $this->agentActor();
        $this->accountId = $this->connectedAccount($this->ada)->id;
    }

    public function test_a_chat_with_one_user_uses_their_account_for_its_repositories_without_a_choice(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->assertUsed([], $this->choiceIn($chatId));

        $this->list($chatId, 'acme/shop');

        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));
    }

    public function test_a_chat_with_somebody_else_uses_the_account_only_once_it_is_chosen(): void
    {
        $sharedId = $this->chatOf($this->ada, $this->bob);
        $choice = $this->choiceIn($sharedId);

        $this->assertUsed([], $choice);
        $this->assertSame('integration.not_chosen', $this->refusalOf($choice));

        $this->dispatch(new SetChatAccountCommand($this->accountId, SetChatAccountData::new($sharedId, ChatAccountAccess::All)));

        $this->assertUsed([$this->accountId], $this->choiceIn($sharedId));
    }

    public function test_the_chat_of_another_user_never_uses_the_account(): void
    {
        $this->chatOf($this->ada);

        $choice = $this->choiceIn($this->chatOf($this->bob));

        $this->assertUsed([], $choice);
        $this->assertTrue($choice->refusal->isEmpty());
    }

    public function test_a_project_that_was_connected_with_an_account_lends_it_to_nobody_else(): void
    {
        $chatId = $this->chatOf($this->bob);
        $account = IntegrationAccount::query()->findOrFail($this->accountId);

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Garden planner')));

        $this->seedAsCommand(static fn () => ProjectGithubAccount::create($account, $project->id, 'acme/shop'));

        $choice = $this->choiceIn($chatId);

        $this->assertUsed([], $choice);
        $this->assertSame('integration.needs_account', $this->refusalOf($choice));

        $address = RepositoryAddress::on('github.com', 'acme/shop')->get();

        $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address));
        $this->assertUsed([], $this->choiceIn($chatId));

        $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->bob->actorId(), $address));
        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));
    }

    public function test_a_chat_an_agent_made_follows_the_chat_it_was_made_in(): void
    {
        foreach ([[$this->ada], [$this->ada, $this->bob]] as $users) {
            $chatId = $this->chatOf(...$users);

            $this->workInRun($this->agent, $chatId);

            $madeId = $this->asActor($this->agent, fn (): string => $this->chatOf($this->ada));

            $this->assertEquals($this->idsIn($this->choiceIn($chatId)), $this->idsIn($this->choiceIn($madeId)));
        }
    }

    public function test_a_second_chat_that_reached_the_turn_holds_the_account_back(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->set($chatId, ChatAccountAccess::All);

        $choice = $this->choiceIn($chatId, $this->chatOf($this->ada, $this->bob));

        $this->assertUsed([], $choice);
        $this->assertSame('integration.held_back', $this->refusalOf($choice));
    }

    public function test_a_chat_with_a_list_opens_those_repositories_and_no_other(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->set($chatId, ChatAccountAccess::Chosen);

        $refused = $this->choiceIn($chatId);

        $this->assertUsed([], $refused);
        $this->assertSame('integration.not_listed', $this->refusalOf($refused));

        $this->list($chatId, 'acme/tools');
        $this->assertUsed([], $this->choiceIn($chatId));

        $this->list($chatId, 'acme/shop');
        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));
    }

    public function test_a_list_of_the_agent_closes_the_account_or_keeps_it_to_the_repositories_of_the_chat(): void
    {
        $chatId = $this->chatOf($this->ada);

        $this->set($chatId, ChatAccountAccess::All);
        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));

        $this->limit([]);
        $closed = $this->choiceIn($chatId);

        $this->assertUsed([], $closed);
        $this->assertSame('integration.not_on_list', $this->refusalOf($closed));

        $this->limit([$this->accountId => ChatAccountAccess::Chosen]);
        $this->assertUsed([], $this->choiceIn($chatId));

        $this->list($chatId, 'acme/shop');
        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));
    }

    public function test_a_turn_of_two_chats_gets_only_what_both_open(): void
    {
        [$wide, $limited] = [$this->chatOf($this->ada), $this->chatOf($this->ada)];

        $this->set($wide, ChatAccountAccess::All);
        $this->set($limited, ChatAccountAccess::Chosen);

        $this->assertUsed([], $this->choiceIn($wide, $limited));
        $this->assertUsed([], $this->choiceIn($limited, $wide));

        $this->list($limited, 'acme/shop');

        $this->assertUsed([$this->accountId], $this->choiceIn($wide, $limited));
        $this->assertUsed([$this->accountId], $this->choiceIn($limited, $wide));
    }

    public function test_an_account_of_github_is_never_tried_at_another_server(): void
    {
        $chatId = $this->chatOf($this->ada);
        $account = IntegrationAccount::query()->findOrFail($this->accountId);

        $this->set($chatId, ChatAccountAccess::All);
        $this->assertUsed([$this->accountId], $this->choiceIn($chatId));

        foreach (['git.example.com/acme/shop', 'https://github.com:8443/acme/shop'] as $text) {
            $address = RepositoryAddress::typed($text)->get();

            $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->ada->actorId(), $address));
            $this->seedAsCommand(static fn () => RepositoryGrant::create($account, $address));

            $this->assertUsed([], $this->choiceFor($address, $chatId));
        }
    }

    public function test_an_agent_that_works_in_no_chat_gets_no_account(): void
    {
        $this->chatOf($this->ada);

        $this->assertUsed([], $this->choiceIn());
    }

    /**
     * Gives the agent the list, as its user.
     *
     * @param  array<string, ChatAccountAccess>  $accesses
     */
    private function limit(array $accesses): void
    {
        $filters = AgentFilters::forActors($this->agent->actorId());
        $agentId = $this->domain(AgentsApi::class)->findFirst($filters)->get()->id;

        $this->asActor($this->ada, fn () => $this->dispatch(new LimitAgentCommand($agentId, new Some($accesses))));
    }

    /**
     * Sets the account in the chat.
     */
    private function set(string $chatId, ChatAccountAccess $access): void
    {
        $account = IntegrationAccount::query()->findOrFail($this->accountId);

        $this->seedAsCommand(static fn () => ChatAccount::create($account, $chatId, $access));
    }

    /**
     * Puts the repository on the list of the chat.
     */
    private function list(string $chatId, string $repository): void
    {
        $address = RepositoryAddress::on('github.com', $repository)->get();

        $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->ada->actorId(), $address));
    }

    /**
     * The id of a chat of the first user, with the others and the agent.
     */
    private function chatOf(Actor ...$users): string
    {
        return $this->domain(InboxesApi::class)->createFor($users[0], 'Talk', [...$users, $this->agent])->id;
    }

    /**
     * What Git may use for a repository of GitHub in a turn that counts for the chats.
     */
    private function choiceIn(string ...$chatIds): GitAccountChoice
    {
        return $this->choiceFor(RepositoryAddress::on('github.com', 'acme/shop')->get(), ...$chatIds);
    }

    /**
     * What Git may use for the repository in a turn that counts for the chats.
     */
    private function choiceFor(RepositoryAddress $address, string ...$chatIds): GitAccountChoice
    {
        $caller = new ContainerCaller($this->agent->actorId(), array_map(InboxSubject::of(...), array_values($chatIds)));

        return $this->app->make(GitAccountReader::class)->accountsFor($caller, $address);
    }

    /**
     * Checks the ids of the accounts Git may use.
     *
     * @param  list<string>  $accountIds
     * @param  GitAccountChoice  $choice
     */
    private function assertUsed(array $accountIds, GitAccountChoice $choice): void
    {
        $this->assertSame($accountIds, $this->idsIn($choice));
    }

    /**
     * The ids of the accounts Git may use.
     *
     * @param  GitAccountChoice  $choice
     * @return list<string>
     */
    private function idsIn(GitAccountChoice $choice): array
    {
        return array_map(static fn (IntegrationAccount $account): string => $account->id, $choice->accounts);
    }

    /**
     * The name of the reason no account may be used.
     */
    private function refusalOf(GitAccountChoice $choice): string
    {
        return $choice->refusal->map(static fn (IntegrationAccountRefused $refused): string => $refused->refusal)->get();
    }
}
