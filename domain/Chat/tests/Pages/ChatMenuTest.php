<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatMenu::class)]
final class ChatMenuTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_delete_warns_when_the_last_chat_of_a_working_agent_would_be_deleted(bool $hasAnother): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chat = $this->inboxWith($user, $agent);

        if ($hasAnother) {
            $this->inboxWith($user, $agent);
        }

        $subject = InboxSubject::of($chat->id);
        $token = DriverRun::hashOf('chat-turn');

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $subject,
            $token,
            AppServerDriver::class,
            DriverRunType::Turn,
        ));

        $groups = $this->open($chat->id)->get()->toArray()['groups'];
        $delete = $groups[array_key_last($groups)]['items'][0]['action']['page'];
        $line = __('chat.chat_actions.delete_line');

        if (! $hasAnother) {
            $stop = trans_choice('chat.chat_actions.delete_stops_agent', 1);
            $line = "{$stop} {$line}";
        }

        $this->assertSame($line, $delete['confirmLine']);
    }

    public function test_pin_a_link_pins_the_address_at_the_top_and_names_the_field_that_is_wrong(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $forms = $this->open($chatId)->get()->forms;
        $form = array_find($forms, static fn ($one): bool => $one->title === __('chat.pin_form.label'));

        $this->withExceptionHandling()
            ->post($form->url, ['destination' => 'example', 'text' => 'The new page'])
            ->assertSessionHasErrors(['destination']);

        $this->post($form->url, ['destination' => 'https://example.com', 'text' => 'The new page'])->assertRedirect();

        $this->assertDatabaseHas('chat_pins', ['inbox_id' => $chatId, 'text' => 'The new page']);
    }

    public function test_a_member_of_the_chat_of_another_is_offered_rename_and_delete_too(): void
    {
        $member = $this->newActor();
        $chat = $this->openInbox('Shared', [$this->actor(), $member]);

        $this->current()->actAs($member);

        $groups = $this->open($chat->id)->get()->toArray()['groups'];
        $labels = collect($groups)->pluck('items')->collapse()->pluck('label')->all();

        $this->assertContains(__('chat.pin_form.label'), $labels);
        $this->assertContains(__('core.frontend.words.rename'), $labels);
        $this->assertContains(__('core.frontend.words.delete'), $labels);
    }

    public function test_an_archived_chat_offers_to_come_back(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->dispatch(new ArchiveInboxCommand($chat->id));

        [, , $related] = $this->open($chat->id)->get()->toArray()['groups'];

        $this->assertSame(
            ReaderActionAddress::of(UnarchiveInboxCommand::class, $chat->id, [
                'notice' => __('chat.chat_actions.unarchived'),
            ]),
            $related['items'][4]['action']['page']['href'],
        );
    }

    public function test_a_favorite_offers_to_be_taken_off_the_favorites(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $request = new MenuRequest(ChatMenu::KEY, $chat->id, $actor);
        [, , $related] = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];

        $this->assertSame(__('chat.chat_actions.remove_from_favorites'), $related['items'][0]['label']);
        $this->assertSame(
            ReaderActionAddress::of(RemoveFavoriteChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $related['items'][0]['action']['page']['href'],
        );
    }

    public function test_a_pinned_tab_offers_to_be_unpinned(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Talk', [$actor]);

        $this->dispatch(new PinChatCommand($chat->id));

        $request = new MenuRequest(ChatMenu::KEY, $chat->id, $actor);
        [, , , $tab] = $this->app->make(ContextMenuRegistry::class)->open($request)->get()->toArray()['groups'];

        $this->assertSame(__('chat.chat_actions.unpin_tab'), $tab['items'][0]['label']);
        $this->assertSame(
            ReaderActionAddress::of(UnpinChatCommand::class, $chat->id, ReaderActionAddress::QUIET),
            $tab['items'][0]['action']['page']['href'],
        );
        $this->assertFalse($tab['items'][0]['action']['isPinned']);
    }

    public function test_a_chat_that_is_gone_has_no_menu(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        $this->dispatch(new DeleteInboxCommand($chat->id));

        $this->assertTrue($this->open($chat->id)->isEmpty());
    }

    /**
     * The menu of the chat, as the signed-in actor opens it.
     *
     * @param  string  $chatId
     * @return Option<MenuData>
     */
    private function open(string $chatId): Option
    {
        $request = new MenuRequest(ChatMenu::KEY, $chatId, $this->current()->actor());

        return $this->app->make(ContextMenuRegistry::class)->open($request);
    }
}
