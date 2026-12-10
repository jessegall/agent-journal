<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Enums\PageData;
use App\Http\View\Projects\ProjectListItemData;
use App\Inboxes\Models\Inbox;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Sessions\Data\ProfileBase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * New chat is a page of its own: the chat bar's agents, the profiles a chat starts on with the main agent's chosen, and
 * no conversation; reading it opens no chat.
 */
#[TestsRoute('GET', 'chat.new-chat')]
final class ChatControllerNewChatGetTest extends GuardedRouteEntryTestCase
{
    public function test_each_project_choice_carries_the_list_item_it_is_drawn_with(): void
    {
        $this->journal->owner()->installProfiles()->project('Library');
        $project = $this->journal->projectCalled('Library');
        $item = ProjectListItemData::fromFolder($project->id, 'Library');

        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('projectChoices.0.item', $item->toArray())->etc(),
        );
    }

    public function test_a_project_linked_on_another_machine_names_that_folder(): void
    {
        $this->journal->owner()->installProfiles();
        $folder = $this->journal->linkedFolder('/Users/lee/tunler', 'lees-mac');
        $item = ProjectListItemData::fromFolder($folder->project_id, 'tunler', 'lees-mac: /Users/lee/tunler');

        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('projectChoices.0.item', $item->toArray())->etc(),
        );
    }

    public function test_the_page_shows_the_chat_bar_and_no_conversation(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');

        $inboxes = Inbox::query()->count();
        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(NewChatPage::COMPONENT)
                ->has('conversation.selectedAgents', 0)
                ->missing('chat')
                ->missing('agentChoices')
                ->reloadOnly('agentChoices', fn (AssertableInertia $options) => $options
                    ->where('agentChoices.status', 'ready')
                    ->has('agentChoices.agents', 1)
                    ->etc())
                ->missing('chat.show')
                ->missing('chat.chats')
                ->where('defaultProfileKey', ProfileBase::agent()->key->key)
                ->where('profiles.0.key', ProfileBase::agent()->key->key)
                ->missing('exportItems')
                ->missing('githubAccount')
                ->missing('addAccountForm')
                ->etc()
                ->reloadOnly(
                    ['exportItems', 'exportAttempt', 'githubAccount'],
                    fn (AssertableInertia $reload) => $reload
                        ->has('exportItems')
                        ->has('exportAttempt')
                        ->has('githubAccount'),
                ),
        )->assertViewHas(
            'page',
            fn (array $page) => $page['liveProps']['addAccountForm']['listeners'][0]['events']
                === [PageData::Accounts->eventName()],
        );

        $this->assertSame($inboxes, Inbox::query()->count());
    }

    public function test_the_chat_roots_are_read_alone_and_no_envelope_carries_them(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(NewChatPage::COMPONENT)
                ->missing('chat')
                ->reloadOnly('unreadCount', fn (AssertableInertia $reload) => $reload
                    ->has('unreadCount')
                    ->missing('conversation')
                    ->missing('members')
                    ->missing('runningCommand')
                    ->missing('debugLines')
                    ->etc())
                ->reloadOnly('conversation', fn (AssertableInertia $reload) => $reload
                    ->has('conversation.selectedAgents')
                    ->missing('unreadCount')
                    ->missing('members')
                    ->etc())
                ->etc(),
        );
    }

    public function test_each_dialog_branch_is_read_alone_and_the_open_request_listens_on_its_own_event(): void
    {
        $journal = $this->journal->owner();
        $attemptId = $journal->asOwner(new IssueProjectExportAttemptCommand('digest-1', 'shop'))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(NewChatPage::COMPONENT)
                ->reloadOnly('exportItems', fn (AssertableInertia $reload) => $reload
                    ->has('exportItems')
                    ->missing('exportAttempt')
                    ->missing('githubAccount')
                    ->missing('exportAvailability')
                    ->etc())
                ->reloadOnly('githubAccount', fn (AssertableInertia $reload) => $reload
                    ->has('githubAccount')
                    ->missing('exportItems')
                    ->missing('exportAttempt')
                    ->etc())
                ->reloadOnly(['exportAttempt', 'exportAvailability'], fn (AssertableInertia $reload) => $reload
                    ->where('exportAttempt.id', $attemptId)
                    ->where('exportAvailability', $attemptId)
                    ->missing('exportItems')
                    ->missing('githubAccount')
                    ->etc())
                ->etc(),
        );
    }

    public function test_a_viewer_who_may_not_create_a_project_is_sent_no_dialog_branch_even_when_it_asks(): void
    {
        $journal = $this->journal->owner()->user('Member');

        $this->actingAs($journal->userCalled('Member'))->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(NewChatPage::COMPONENT)
                ->reload(
                    only: ['exportItems', 'exportAttempt', 'exportAvailability', 'githubAccount'],
                    callback: fn (AssertableInertia $reload) => $reload
                        ->missing('exportItems')
                        ->missing('exportAttempt')
                        ->missing('exportAvailability')
                        ->missing('githubAccount')
                        ->etc(),
                )
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
