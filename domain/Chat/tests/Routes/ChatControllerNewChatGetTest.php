<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Http\Events\PageChanged;
use App\Http\Pages\Projects\ProjectListItem;
use App\Inboxes\Models\Inbox;
use App\Profiles\Data\ProfileBase;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Controllers\ChatController;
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
        $item = ProjectListItem::of($project->id, 'Library', null);

        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->where('projectChoices.0.item', $item->toArray())->etc(),
        );
    }

    public function test_the_page_shows_the_chat_bar_and_no_conversation(): void
    {
        $this->journal->owner()->installProfiles()->idleAgent('Agent 2', 'agent');

        $inboxes = Inbox::query()->count();
        $this->actingAs($this->journal->ownerUser())->get(route('chat.new-chat'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ChatController::NEW_CHAT_PAGE)
                ->has('chat.agents', 1)
                ->missing('chat.conversation')
                ->where('chat.chats', [])
                ->where('selectedProfileKey', ProfileBase::agent()->key)
                ->where('profiles.0.key', ProfileBase::agent()->key)
                ->missing('exports')
                ->missing('githubAccount')
                ->missing('addAccountForm')
                ->etc()
                ->reloadOnly(
                    ['exports', 'exportAttempt', 'isLocalInstallation', 'githubAccount'],
                    fn (AssertableInertia $reload) => $reload
                        ->has('exports')
                        ->has('exportAttempt')
                        ->has('isLocalInstallation')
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
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
