<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Models\User;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatsIndexPage::class)]
final class ChatsIndexPageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_actor_s_inboxes_are_its_chats(): void
    {
        $chat = $this->chat();

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Chats')
            ->where('results.items.0.key', $chat->id)
            ->where('landing.ways.0.line', __('chat.landing.way_line'))
            ->where('frame.actions.primary.href', route('chats.new')));
    }

    public function test_the_list_reloads_when_what_shows_of_an_agent_changes_and_not_on_every_tool_it_uses(): void
    {
        $this->chat();

        $listeners = json_encode($this->get('/chats')->viewData('page')['liveProps']['results'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('.DriverRunShownEvent', $listeners);
        $this->assertStringNotContainsString('.DriverRunEvent"', $listeners);
    }

    public function test_each_chat_carries_how_many_messages_the_viewer_has_not_read(): void
    {
        $different = $this->actor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$different, $viewer]);

        $this->asActor($different, fn () => $inboxes->send($chat->id, 'One'));
        $this->asActor($different, fn () => $inboxes->send($chat->id, 'Two'));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $chat->id)
            ->where('results.items.0.count', 2)
            ->where('frame.itemComponent.path', 'components/list/ChatItem'));
    }

    public function test_an_archived_chat_stands_only_among_the_archived_ones(): void
    {
        $chat = $this->chat();

        $this->domain(InboxesApi::class)->archive($chat->id);

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->etc());

        $this->get('/chats?filter=archived')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $chat->id)
            ->etc());
    }

    public function test_the_favorites_stand_above_the_other_chats_each_with_its_count(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $favorite = $inboxes->create(label: 'Release', members: [$viewer]);
        $chat = $inboxes->create(label: 'Talk', members: [$viewer]);
        $newest = $inboxes->create(label: 'Release notes', members: [$viewer]);

        $this->dispatch(new AddFavoriteChatCommand($favorite->id));

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $response = $this->get('/chats');
            $preferenceReads = array_filter(
                DB::getQueryLog(),
                static fn (array $query): bool => str_contains($query['query'], '"chat_preferences"')
                    && str_contains($query['query'], '"is_favorite"'),
            );
        } finally {
            DB::disableQueryLog();
        }

        $this->assertCount(1, $preferenceReads);
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $favorite->id)
            ->where('results.items.0.section', 'favorites')
            ->where('results.items.0.isFavorite', true)
            ->where('results.items.0.favoriteHref', route('chats.unfavorite', $favorite->id))
            ->where('results.items.1.key', $newest->id)
            ->where('results.items.1.section', 'others')
            ->where('results.items.1.favoriteHref', route('chats.favorite', $newest->id))
            ->where('results.items.2.key', $chat->id)
            ->where('results.sections', [
                [
                    'key' => 'favorites',
                    'label' => __('chat.chat_section.favorites'),
                    'total' => 1,
                    'isRest' => false,
                    'isFolding' => false,
                    'isFolded' => false,
                    'hiddenGroupCount' => 0,
                ],
                [
                    'key' => 'others',
                    'label' => __('chat.chat_section.others'),
                    'total' => 2,
                    'isRest' => true,
                    'isFolding' => false,
                    'isFolded' => false,
                    'hiddenGroupCount' => 0,
                ],
            ]));

        $this->get('/chats?search=release')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 2)
            ->where('results.sections.0.total', 1)
            ->where('results.sections.1.total', 1));
    }

    public function test_a_section_without_chats_is_left_out(): void
    {
        $chat = $this->chat();

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 1)
            ->where('results.sections.0.key', 'others'));

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 1)
            ->where('results.sections.0.key', 'favorites'));

        $this->get('/chats?filter=archived')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.sections', 0));
    }

    public function test_the_favorites_of_someone_else_are_not_the_viewer_s(): void
    {
        $other = $this->newActor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $inboxes->create(label: 'Talk', members: [$other, $viewer]);

        $this->asActor($other, fn () => $this->dispatch(new AddFavoriteChatCommand($chat->id)));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.section', 'others')
            ->where('results.items.0.isFavorite', false));
    }

    public function test_the_second_page_goes_on_after_the_favorites_with_the_full_counts(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $oldest = $inboxes->create(label: 'Oldest', members: [$viewer]);
        $favorite = $inboxes->create(label: 'Favorite', members: [$viewer]);

        foreach (range(1, 49) as $number) {
            $inboxes->create(label: "Talk {$number}", members: [$viewer]);
        }

        $this->dispatch(new AddFavoriteChatCommand($favorite->id));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 50)
            ->where('results.items.0.key', $favorite->id));

        $this->get('/chats?page=2')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $oldest->id)
            ->where('results.sections.0.total', 1)
            ->where('results.sections.1.total', 50));
    }

    public function test_the_owner_of_the_journal_sees_every_chat_and_finds_it_marked_as_not_theirs(): void
    {
        $other = $this->newActor();
        $owner = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $mine = $inboxes->create(label: 'Release mine', members: [$owner]);
        $theirs = $inboxes->create(label: 'Release theirs', members: [$other]);

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);
        $this->asActor($other, fn () => $inboxes->send($theirs->id, 'Hello'));

        $this->get('/chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $theirs->id)
            ->where('results.items.0.lineType', __('chat.list.others_mark'))
            ->where('results.items.0.count', 0)
            ->where('results.items.1.key', $mine->id)
            ->where('results.items.1.lineType', null));

        $this->get('/chats?search=theirs')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $theirs->id));
    }

    public function test_what_agents_say_among_themselves_is_no_chat_in_the_list(): void
    {
        $owner = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $mine = $inboxes->create(label: 'Release mine', members: [$owner, $this->agentActor()]);

        $inboxes->create(label: 'Release work', members: [$this->agentActor(), $this->agentActor()]);

        User::query()->whereKey($owner->actorId())->update(['is_owner' => true]);

        $this->get('/chats?search=release')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $mine->id));
    }

    public function test_a_user_who_does_not_own_the_journal_sees_only_their_own_chats(): void
    {
        $other = $this->newActor();
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $mine = $inboxes->create(label: 'Release mine', members: [$viewer]);

        $inboxes->create(label: 'Release theirs', members: [$other]);

        $this->get('/chats?search=release')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('results.items.0.key', $mine->id));
    }

    private function chat(): InboxContract
    {
        $actor = $this->actor();

        return $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$actor]);
    }
}
