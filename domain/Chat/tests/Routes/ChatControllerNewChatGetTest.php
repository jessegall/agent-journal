<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Events\PageChanged;
use App\Http\View\Projects\ProjectListItemData;
use App\Inboxes\Models\Inbox;
use App\Profiles\Data\ProfileBase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Pages\NewChat\NewChatPage;
use Inertia\Testing\AssertableInertia;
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
        $item = ProjectListItemData::fromFolder($project->id, 'Library', null);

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
                ->has('chat.selectedAgents', 0)
                ->missing('agentChoices')
                ->reloadOnly('agentChoices', fn (AssertableInertia $options) => $options
                    ->where('agentChoices.status', 'ready')
                    ->has('agentChoices.agents', 1)
                    ->etc())
                ->missing('chat.show')
                ->where('chat.chats', [])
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
            fn (array $page) => in_array(
                PageChanged::NAME,
                $page['liveProps']['addAccountForm']['listeners'][0]['events'],
                true,
            ),
        );

        $this->assertSame($inboxes, Inbox::query()->count());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(ChatDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
