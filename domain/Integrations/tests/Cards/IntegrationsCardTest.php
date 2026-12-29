<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Cards;

use App\Engine\Options\Option;
use Domain\Chat\Tests\Support\OpenChatPage;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Actions\OfferedAction;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Commands\AddChatRepository\AddChatRepositoryCommand;
use Domain\Integrations\Commands\ListProjectOfChat\ListProjectOfChatCommand;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Data\AddChatRepositoryData;
use Domain\Integrations\Data\SetChatAccountData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Http\Cards\IntegrationsCard;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\ProjectGithubAccount;
use Domain\Integrations\Tests\Support\PlaysGitlab;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IntegrationsCard::class)]
final class IntegrationsCardTest extends EngineTestCase
{
    use OpensCards;
    use PlaysGitlab;
    use SeedsAccounts;
    use SeedsIntegrations;
    use SeedsServices;

    public function test_one_press_on_an_integration_lets_the_agents_do_everything_and_another_makes_them_wait_again(): void
    {
        $this->fakeSecrets();

        $owner = $this->actor();
        $agent = $this->newActor();
        $account = $this->weatherAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $agent])->id;

        $this->workInRun($agent, $chatId);

        $shown = $this->accountIn($chatId);

        $this->assertSame($account->id, $shown['key']);
        $this->assertSame(ChatAccountAccess::NeedsApproval->label(), $shown['access']);
        $this->assertCount(3, $shown['choices']);
        $this->assertSame([IntegrationsCard::valueName('integrations')], $shown['choices'][0]['action']['only']);
        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->press($chatId, $shown, ChatAccountAccess::AtOnce);

        $this->assertFalse($this->offerOf($agent, 'createAlert')->needsApproval);

        $this->press($chatId, $shown, ChatAccountAccess::NeedsApproval);

        $this->assertTrue($this->offerOf($agent, 'createAlert')->needsApproval);
    }

    public function test_anyone_else_sees_an_account_that_is_on_without_a_control_and_none_that_is_off(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->newActor();
        $member = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $member])->id;
        $accountId = $this->asActor($owner, fn (): string => $this->connectedAccount($owner)->id);

        $this->assertSame([], $this->shownIn($chatId)['accounts']);

        $data = SetChatAccountData::new($chatId, ChatAccountAccess::All);

        $this->asActor($owner, fn () => $this->dispatch(new SetChatAccountCommand($accountId, $data)));

        $card = $this->shownIn($chatId);
        $shown = $card['accounts'][0];

        $this->assertSame([], $shown['choices']);
        $this->assertNull($shown['action']);
        $this->assertStringContainsString($owner->name(), $shown['line']);
        $this->assertFalse($card['canAdd']);
    }

    /**
     * @param  ChatAccountAccess  $access
     * @param  list<string|null>  $owners  what stands before each name on the list, if anything does
     * @param  bool  $canAdd
     */
    #[TestWith([ChatAccountAccess::Off, [], false])]
    #[TestWith([ChatAccountAccess::All, [null], false])]
    #[TestWith([ChatAccountAccess::Chosen, ['acme/'], true])]
    public function test_the_card_shows_the_list_of_the_chat_only_while_an_account_uses_it(
        ChatAccountAccess $access,
        array $owners,
        bool $canAdd,
    ): void {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;

        $this->dispatch(new AddChatRepositoryCommand($account->id, AddChatRepositoryData::new($chatId, 'acme/shop')));
        $this->dispatch(new SetChatAccountCommand($account->id, SetChatAccountData::new($chatId, $access)));

        $shown = $this->shownIn($chatId);

        $this->assertSame($owners, array_column($shown['repositories'], 'owner'));
        $this->assertSame($canAdd, $shown['canAdd']);
        $this->assertNotNull($shown['emptyNote']);
    }

    public function test_the_open_card_is_read_again_for_its_own_chat_alone(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $here = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;
        $away = $this->domain(InboxesApi::class)->createFor($owner, 'Play', [$owner, $this->agentActor()])->id;
        $piece = IntegrationsCard::valueName('integrations');

        $open = OpenChatPage::open($this, route('chats.show', $here));

        $open->show($piece);

        $elsewhere = new AddChatRepositoryCommand($account->id, AddChatRepositoryData::new($away, 'acme/shop'));
        $own = new AddChatRepositoryCommand($account->id, AddChatRepositoryData::new($here, 'acme/site'));

        $this->assertNotContains($piece, $open->readsFor(fn () => $this->dispatch($elsewhere)));
        $this->assertContains($piece, $open->readsFor(fn () => $this->dispatch($own)));
    }

    public function test_the_list_holds_each_project_of_the_chat_once_with_its_repository_or_without_one(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $inboxId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;

        foreach ([
            'Shop' => 'https://github.com/acme/shop',
            'Plans' => null,
        ] as $name => $repository) {
            $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: $name)));

            $this->dispatch(new ListProjectOfChatCommand(
                $inboxId,
                $project->id,
                $owner->actorId(),
                Option::fromValue($repository),
            ));
        }

        $data = SetChatAccountData::new($inboxId, ChatAccountAccess::Chosen);

        $this->dispatch(new SetChatAccountCommand($account->id, $data));

        $this->assertSame(['shop', 'Plans'], array_column($this->shownIn($inboxId)['repositories'], 'name'));
    }

    public function test_the_picker_holds_what_the_account_reads_and_a_tick_puts_it_on_the_list(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;
        $data = SetChatAccountData::new($chatId, ChatAccountAccess::Chosen);

        $this->dispatch(new SetChatAccountCommand($account->id, $data));

        $group = $this->pickerIn($chatId)['groups'][0];

        $this->assertSame('octo-test', $group['name']);

        $this->assertSame(['octo-test', self::READABLE_REPOSITORY, 'octo-test/notes'], array_column(
            $group['options'],
            'repository',
        ));

        $this->assertSame([false, false, false], array_column($group['options'], 'isListed'));

        $this->post($group['addHref'], ['repository' => self::READABLE_REPOSITORY])->assertRedirect();

        $options = $this->pickerIn($chatId)['groups'][0]['options'];

        $this->assertSame([false, true, false], array_column($options, 'isListed'));

        $this->post($options[1]['removeHref'])->assertRedirect();

        $this->assertFalse(ChatRepository::query()->listedIn($chatId)->exists());
    }

    public function test_the_picker_lists_the_projects_of_gitlab_by_group_and_a_tick_opens_one(): void
    {
        $this->fakeSecrets();

        $this->playGitlab();

        $owner = $this->actor();

        $this->gitlabAccount($owner);

        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;
        $groups = $this->pickerIn($chatId)['groups'];

        $this->assertSame(['gitlab.com/ada', 'gitlab.com/acme/web'], array_column($groups, 'name'));
        $this->assertSame(['acme/web', 'gitlab.com/acme/web/site'], array_column($groups[1]['options'], 'repository'));

        $this->post($groups[1]['addHref'], ['repository' => 'gitlab.com/acme/web/site'])->assertRedirect();
        $this->post($groups[0]['addHref'], [
            'repository' => 'ada',
            'isWholeOwner' => true,
        ])->assertRedirect();

        $listed = $this->pickerIn($chatId)['groups'];

        $this->assertSame([true, false], array_column($listed[0]['options'], 'isListed'));
        $this->assertSame([false, true], array_column($listed[1]['options'], 'isListed'));
    }

    public function test_the_picker_opens_with_the_repositories_of_the_projects_first(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;

        foreach (['Octo-Test/Garden', 'octo-test/notes'] as $repository) {
            $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: $repository)));

            $this->seedAsCommand(static fn () => ProjectGithubAccount::create(
                IntegrationAccount::query()->findOrFail($account->id),
                $project->id,
                $repository,
            ));
        }

        $data = SetChatAccountData::new($chatId, ChatAccountAccess::Chosen);

        $this->dispatch(new SetChatAccountCommand($account->id, $data));

        $this->assertArrayNotHasKey('picker', $this->cardIn($chatId, IntegrationsCard::class));

        $options = $this->pickerIn($chatId)['groups'][0]['options'];

        $this->assertSame(['octo-test/garden', 'octo-test/notes'], array_column($options, 'repository'));
    }

    public function test_a_pasted_address_is_found_when_the_account_reaches_it(): void
    {
        $this->setUpSeedsIntegrations();

        $this->fakeSecrets();
        $this->fakeGithub();

        $owner = $this->actor();
        $account = $this->connectedAccount($owner);
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Work', [$owner, $this->agentActor()])->id;
        $data = SetChatAccountData::new($chatId, ChatAccountAccess::Chosen);

        $this->dispatch(new SetChatAccountCommand($account->id, $data));

        $found = $this->pickerIn($chatId, 'https://github.com/'.self::READABLE_REPOSITORY);

        $this->assertSame(self::READABLE_REPOSITORY, $found['groups'][0]['options'][0]['repository']);
        $this->assertSame('acme/secret', $this->pickerIn($chatId, 'acme/secret')['notReached']);

        // The account reads a repository of this name at GitHub, and nothing on another server.
        $elsewhere = 'git.example.com/'.self::READABLE_REPOSITORY;

        $this->assertSame($elsewhere, $this->pickerIn($chatId, $elsewhere)['notReached']);
    }

    public function test_the_button_is_marked_for_the_owner_alone_while_an_integration_waits_for_a_sign_in(): void
    {
        $this->fakeSecrets();

        $member = $this->newActor();
        $owner = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->createFor($owner, 'Weather', [$owner, $member])->id;

        $this->weatherAccount($owner);

        $this->assertFalse($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);

        $this->waitingAccount($owner);

        $this->assertTrue($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);

        $this->actingAs($member);
        $this->current()->actAs($member);

        $this->assertFalse($this->badgeIn($chatId, IntegrationsCard::class)['needsViewer']);
    }

    /**
     * What the card of the chat shows.
     *
     * @param  string  $chatId
     * @return array<string, mixed>
     */
    private function shownIn(string $chatId): array
    {
        return $this->cardIn($chatId, IntegrationsCard::class)['integrations'];
    }

    /**
     * The first account the card shows.
     *
     * @param  string  $chatId
     * @return array<string, mixed>
     */
    private function accountIn(string $chatId): array
    {
        return $this->shownIn($chatId)['accounts'][0];
    }

    /**
     * What the picker of the card holds, for a pasted address when there is one.
     *
     * @param  string  $chatId
     * @param  string  $address
     * @return array<string, mixed>
     */
    private function pickerIn(string $chatId, string $address = ''): array
    {
        return $this->cardIn($chatId, IntegrationsCard::class, 'picker', ['address' => $address])['picker'];
    }

    /**
     * Presses the access on the control of the account.
     *
     * @param  string  $chatId
     * @param  array<string, mixed>  $account
     * @param  ChatAccountAccess  $access
     */
    private function press(string $chatId, array $account, ChatAccountAccess $access): void
    {
        $labels = array_column($account['choices'], 'label');
        $choice = $account['choices'][array_search($access->label(), $labels, true)];

        $this->from(route('chats.show', $chatId))
            ->post($choice['action']['href'])
            ->assertRedirect(route('chats.show', $chatId));
    }

    /**
     * The action of the weather service as the agent is offered it.
     */
    private function offerOf(mixed $agent, string $key): OfferedAction
    {
        $offers = $this->app->make(OfferedActionReader::class)->all($agent->actorId());

        return array_values(
            array_filter($offers, static fn (OfferedAction $offer): bool => $offer->action->key === $key),
        )[0];
    }
}
