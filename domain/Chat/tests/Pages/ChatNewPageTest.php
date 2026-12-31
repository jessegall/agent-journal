<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Codex;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Drivers\Accounts\Events\AccountCreated;
use App\Engine\Drivers\Accounts\Events\AccountDeleted;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Accounts\Events\AccountRenewed;
use App\Engine\Drivers\Accounts\Events\AccountUpdated;
use App\Engine\Drivers\Accounts\Events\AccountUsageLimitsRecorded;
use App\Engine\Drivers\Accounts\Events\AccountUsageRecorded;
use App\Http\Live\LiveGroup;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ReadsLiveEvents;

#[TestSubject(ChatNewPage::class)]
final class ChatNewPageTest extends EngineTestCase
{
    use ReadsLiveEvents;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The chat a terminal started in the connected project.
     */
    public function test_the_name_in_the_address_is_the_name_the_form_starts_with(): void
    {
        $this->actor();

        $this->get('/chats/new?name='.rawurlencode('Garden notes'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.name', 'Garden notes'));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.name', null));
    }

    public function test_it_asks_where_the_chat_works_only_when_the_address_names_nothing(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', true));

        $this->get('/chats/new?name=Garden')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', false));
    }

    public function test_a_journal_on_a_server_names_that_server(): void
    {
        $this->actor();

        config(['journal.on_server' => false]);

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', true)
            ->where('form.elsewhere.label', __('core.support.elsewhere_card.elsewhere_label')));

        config(['journal.on_server' => true]);

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.asksWhere', true)
            ->where('form.elsewhere.label', __('core.support.elsewhere_card.on_server_label')));
    }

    public function test_a_terminals_local_account_is_not_offered_for_a_chat_that_runs_on_the_server(): void
    {
        $this->actor();

        $data = CreateLocalAccountData::new(new ClaudeAccountProvider());

        $this->dispatch(new CreateLocalAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAB', $data));

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('chat/New')
            ->where('accountOptions', []));
    }

    public function test_an_account_added_later_is_read_by_itself_after_the_change_of_the_list(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('accountOptions', [])
            ->where('form.start.account', null));

        $listened = $this->liveEventsOf('/chats/new', 'accountOptions');

        $this->assertSame([LiveGroup::nameOf(AccountListEvent::class)], $listened);

        $account = $this->codexAccount('Main');

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('accountOptions', fn (AssertableInertia $reload) => $reload
                ->where('accountOptions.0.id', $account)
                ->missing('form')));
    }

    public function test_the_list_changes_with_an_account_and_never_with_its_use(): void
    {
        $provider = new ClaudeAccountProvider();
        $changes = [
            new AccountCreated('one', $provider),
            new AccountUpdated('one', $provider),
            new AccountRenewed('one', $provider),
            new AccountDeleted('one', $provider),
        ];
        $uses = [
            new AccountUsageRecorded('one', $provider, 10),
            new AccountUsageLimitsRecorded('one', $provider),
        ];
        $list = LiveGroup::nameOf(AccountListEvent::class);

        foreach ($changes as $change) {
            $this->assertContains($list, LiveGroup::namesOf($change));
        }

        foreach ($uses as $use) {
            $this->assertNotContains($list, LiveGroup::namesOf($use));
        }
    }

    public function test_without_projects_the_form_offers_no_project(): void
    {
        $this->actor();

        $this->get('/chats/new?connecting=1')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projectOptions.projects', [])
            ->where('startSection', null));
    }

    public function test_it_opens_with_what_the_newest_chat_runs_on(): void
    {
        Queue::fake();

        $this->actor();

        $account = $this->codexAccount('Main');

        $this->codexAccount('Newer');

        $this->post(route('chats.store'), self::valuesOn($account))->assertRedirect();

        $this->get('/chats/new')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('form.start.account', $account)
            ->where('form.start.model', Codex\Model::Luna->key())
            ->where('form.start.effort', Codex\Effort::High->key())
            ->has('layout.tabs', 2)
            ->where('layout.tabs.1.key', ChatTabData::NEW_CHAT));
    }

    public function test_the_chat_starts_with_the_message_and_its_files_and_never_without_both(): void
    {
        Queue::fake();

        $this->actor();

        $values = self::valuesOn($this->codexAccount('Main'));
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Read me');

        $this->post(route('chats.store'), [
            ...$values,
            'files' => [$file],
        ])->assertRedirect();

        $chats = $this->domain(InboxesApi::class);
        $chat = $chats->findMany(InboxFilters::all()->limit(1))->first();
        $message = $chats->findMessages(MessageFilters::inInbox($chat->id)->withQuoteAndFiles()->last(1))->first();

        $this->assertSame($values['body'], $message->body);
        $this->assertCount(1, $message->attachedUploads());

        $this->withExceptionHandling()->post(route('chats.store'), [
            ...$values,
            'body' => '',
        ])->assertSessionHasErrors('body');
    }

    /**
     * What the page sends for a chat on the account.
     *
     * @param  string  $accountId
     * @return array<string, string>
     */
    private static function valuesOn(string $accountId): array
    {
        return [
            'body' => 'The export crashes',
            'account' => $accountId,
            'model' => Codex\Model::Luna->key(),
            'effort' => Codex\Effort::High->key(),
        ];
    }
}
