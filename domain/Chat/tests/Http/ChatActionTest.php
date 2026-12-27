<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Engine\Bus\Command;
use App\Http\Actions\ReaderActionAddress;
use App\Models\User;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Models\ChatPreference;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\ShareUpload\ShareUploadCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What each action a page of the chats offers does, and where the user is afterwards.
 */
#[TestSubject(ChatActionsData::class)]
final class ChatActionTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * What changes nothing for the others in the chat.
     */
    private const array OWN_TAB = ['favorite', 'unfavorite', 'pin', 'unpin', 'move', 'close'];

    /**
     * What changes the chat or its files for everybody in it.
     */
    private const array FOR_ALL = ['archive', 'unarchive', 'share file', 'delete file'];

    /**
     * What only the owner of the chat may do, who also wrote its message.
     */
    private const array OF_OWNER = ['change message', 'delete message', 'rename', 'delete'];

    public function test_the_viewer_makes_the_chat_one_of_its_favorites(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(AddFavoriteChatCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseHas('chat_preferences', [
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->actorId(),
            'is_favorite' => true,
        ]);
    }

    public function test_a_page_that_is_already_left_gets_nothing_back(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->postJson($this->addressOf(AddFavoriteChatCommand::class, $chat->id))->assertNoContent();

        $this->assertDatabaseHas('chat_preferences', [
            'inbox_id' => $chat->id,
            'actor_id' => $viewer->actorId(),
            'is_favorite' => true,
        ]);
    }

    public function test_the_viewer_takes_the_chat_off_its_favorites(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(RemoveFavoriteChatCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }

    public function test_a_page_that_is_left_after_a_favorite_goes_gets_nothing_back(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->dispatch(new AddFavoriteChatCommand($chat->id));

        $this->postJson($this->addressOf(RemoveFavoriteChatCommand::class, $chat->id))->assertNoContent();

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }

    public function test_the_viewer_pins_its_tab_of_the_chat(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(PinChatCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $preference = ChatPreference::query()->forActor($viewer)->inChat($chat->id)->sole();

        $this->assertTrue($preference->isPinned());
    }

    public function test_the_viewer_takes_its_tab_of_the_chat_off_its_pinned_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->dispatch(new PinChatCommand($chat->id));

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(UnpinChatCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertDatabaseMissing('chat_preferences', ['inbox_id' => $chat->id]);
    }

    public function test_the_viewer_hides_the_chat_from_its_tabs(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(HideInboxCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertFalse(
            $this->domain(InboxesApi::class)->findMany(InboxFilters::shownTo($viewer)->only($chat->id))->isNotEmpty(),
        );
    }

    public function test_the_chat_goes_to_the_archive_and_its_page_stays_open(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}")
            ->post($this->addressOf(ArchiveInboxCommand::class, $chat->id))
            ->assertRedirect("/chats/{$chat->id}");

        $this->assertTrue($inboxes->findOrFailById($chat->id)->isArchived);
    }

    public function test_the_page_says_what_happened_to_the_chat(): void
    {
        $chat = $this->openInbox('Talk', [$this->actor()]);

        foreach ([ArchiveInboxCommand::class => 'archived', UnarchiveInboxCommand::class => 'unarchived'] as $command => $done) {
            $notice = __("chat.chat_actions.{$done}");

            $this->from("/chats/{$chat->id}")
                ->post(ReaderActionAddress::of($command, $chat->id, ['notice' => $notice]))
                ->assertRedirect("/chats/{$chat->id}")
                ->assertInertiaFlash('notice', $notice);
        }
    }

    public function test_the_chat_comes_back_from_the_archive(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->dispatch(new ArchiveInboxCommand($chat->id));

        $this->from('/chats')
            ->post($this->addressOf(UnarchiveInboxCommand::class, $chat->id))
            ->assertRedirect('/chats');

        $this->assertFalse($inboxes->findOrFailById($chat->id)->isArchived);
    }

    public function test_the_chat_is_gone_and_its_page_gives_way_to_the_list(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from("/chats/{$chat->id}/activity")
            ->post($this->addressOf(DeleteInboxCommand::class, $chat->id))
            ->assertRedirect('/chats');

        $this->assertTrue($inboxes->findById($chat->id)->isEmpty());
    }

    public function test_the_chat_gets_the_name_given(): void
    {
        $viewer = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->from('/chats')
            ->post($this->addressOf(RenameInboxCommand::class, $chat->id), ['label' => 'Garden'])
            ->assertRedirect('/chats');

        $this->assertSame('Garden', $inboxes->findOrFailById($chat->id)->label);
    }

    public function test_a_chat_keeps_its_name_when_none_is_given(): void
    {
        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);

        $this->expectException(ValidationException::class);

        $this->post($this->addressOf(RenameInboxCommand::class, $chat->id), ['label' => ' ']);
    }

    public function test_a_file_of_the_viewers_chat_moves_to_the_shared_folder(): void
    {
        Storage::fake('uploads');

        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);
        $file = UploadedFile::fake()->create('plan.pdf', 3);
        $upload = $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)));

        $share = $this->addressOf(ShareUploadCommand::class, $chat->id, ['upload' => $upload->id]);

        $this->from(route('files.index'))->post($share)->assertRedirect(route('files.index'));

        $filters = UploadFilters::inInbox($chat->id)->only($upload->id);
        $shared = $this->domain(InboxesApi::class)->findUploads($filters)->sole();

        $this->assertTrue($shared->isShared());
    }

    public function test_a_user_changes_and_deletes_a_message_of_its_own(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor()]);
        $kept = $inboxes->send($chat->id, 'Helo');
        $gone = $inboxes->send($chat->id, 'Never mind');

        $this->post(
            $this->addressOf(UpdateMessageCommand::class, $chat->id, ['message' => $kept->id]),
            ['body' => 'Hello'],
        )->assertRedirect();
        $this->post(
            $this->addressOf(DeleteMessageCommand::class, $chat->id, ['message' => $gone->id]),
        )->assertRedirect();

        $this->assertSame(['Hello'], $this->bodiesIn($chat->id));
    }

    public function test_a_changed_message_waits_again_for_who_read_it_and_wakes_its_agent(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor(), $agent]);
        $sent = $inboxes->send($chat->id, 'Helo');
        $waiting = MessageFilters::inInbox($chat->id)->waitingFor($agent);

        $this->asActor($agent, static fn () => $inboxes->read([$chat->id], [$sent->id => $sent->version]));
        $this->assertCount(0, $inboxes->findMessages($waiting, new MessageHeaders()));

        $this->post(
            $this->addressOf(UpdateMessageCommand::class, $chat->id, ['message' => $sent->id]),
            ['body' => 'Hello'],
        )->assertRedirect();

        $this->assertCount(1, $inboxes->findMessages($waiting, new MessageHeaders()));
        Queue::assertPushed(ReplyToMessage::class, 2);

        $text = $this->app->make(MessageTextWriter::class)->textsOf($chat->id, [$sent->id], $agent)->text;

        $this->assertStringContainsString(__('agents.messages.text.changed'), $text);
        $this->assertTrue($this->get("/chats/{$chat->id}")->inertiaProps('entries')['items'][0]['isEdited']);
    }

    public function test_a_message_of_somebody_else_is_left_alone(): void
    {
        $this->withExceptionHandling();

        $other = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $chat = $this->openInbox('Talk', [$this->actor(), $other]);
        $theirs = $this->asActor($other, static fn () => $inboxes->send($chat->id, 'Mine'));

        $this->post(
            $this->addressOf(UpdateMessageCommand::class, $chat->id, ['message' => $theirs->id]),
            ['body' => 'Yours'],
        )->assertSessionHasErrors('form');
        $this->post(
            $this->addressOf(DeleteMessageCommand::class, $chat->id, ['message' => $theirs->id]),
        )->assertSessionHasErrors('form');

        $this->assertSame(['Mine'], $this->bodiesIn($chat->id));
    }

    public function test_a_stranger_may_nothing(): void
    {
        $this->assertSame([], $this->allowedTo(fn (): User => $this->newActor()));
    }

    public function test_who_reads_along_changes_only_the_tab(): void
    {
        $allowed = $this->allowedTo(fn (string $chatId): User => $this->memberOf($chatId, InboxAccess::Read));

        $this->assertSame(self::OWN_TAB, $allowed);
    }

    public function test_a_member_changes_the_chat_but_neither_its_name_nor_a_message_of_another(): void
    {
        $allowed = $this->allowedTo(fn (string $chatId): User => $this->memberOf($chatId, InboxAccess::Full));

        $this->assertSame([...self::OWN_TAB, ...self::FOR_ALL], $allowed);
    }

    public function test_the_owner_may_everything(): void
    {
        $allowed = $this->allowedTo(static fn (string $chatId, User $owner): User => $owner);

        $this->assertSame([...self::OWN_TAB, ...self::FOR_ALL, ...self::OF_OWNER], $allowed);
    }

    /**
     * @param  string  $inboxId
     * @return list<string>
     */
    private function bodiesIn(string $inboxId): array
    {
        return $this->domain(InboxesApi::class)
            ->findMessages(MessageFilters::inInbox($inboxId)->first(10))
            ->map(static fn (MessageContract $message): string => $message->body)
            ->values()
            ->all();
    }

    /**
     * The address a page posts to for the action on the chat.
     *
     * @param  class-string<Command>  $command
     * @param  string  $chatId
     * @param  array<string, string>  $values
     * @return string
     */
    private function addressOf(string $command, string $chatId, array $values = []): string
    {
        return ReaderActionAddress::of($command, $chatId, [...$values, ...ReaderActionAddress::QUIET]);
    }

    /**
     * The names of the actions somebody may run on a chat of another, in the order they are tried.
     *
     * @param  callable(string, User): User  $viewerOf
     * @return list<string>
     */
    private function allowedTo(callable $viewerOf): array
    {
        Storage::fake('uploads');

        $owner = $this->actor();
        $chat = $this->openInbox('Talk', [$owner]);
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Short');

        $this->post(route('chats.messages.store', $chat->id), [
            'body' => 'See the file',
            'files' => [$file],
        ]);

        $viewer = $viewerOf($chat->id, $owner);

        $this->withExceptionHandling()->actingAs($viewer);
        $this->current()->actAs($viewer);

        $allowed = [];

        foreach ($this->requestsOn($chat->id) as $name => [$address, $values]) {
            $response = $this->from('/chats')->post($address, $values);
            $isRefused = session()->has('errors');

            $this->assertContains($response->status(), [302, 404, 403], $name);

            $this->flushSession();

            if ($response->isRedirect() && ! $isRefused) {
                $allowed[] = $name;
            }
        }

        return $allowed;
    }

    /**
     * What a page sends for each action, by its name.
     *
     * @param  string  $chatId
     * @return array<string, array{string, array<string, string>}>
     */
    private function requestsOn(string $chatId): array
    {
        $inboxes = $this->domain(InboxesApi::class);
        $file = ['upload' => $inboxes->findUploads(UploadFilters::inInbox($chatId))->sole()->id];
        $message = ['message' => $inboxes->findMessages(MessageFilters::inInbox($chatId))->sole()->id];

        return [
            'favorite' => [ReaderActionAddress::of(AddFavoriteChatCommand::class, $chatId), []],
            'unfavorite' => [ReaderActionAddress::of(RemoveFavoriteChatCommand::class, $chatId), []],
            'pin' => [ReaderActionAddress::of(PinChatCommand::class, $chatId), []],
            'unpin' => [ReaderActionAddress::of(UnpinChatCommand::class, $chatId), []],
            'move' => [route('chats.move', $chatId), []],
            'close' => [ReaderActionAddress::of(HideInboxCommand::class, $chatId), []],
            'archive' => [ReaderActionAddress::of(ArchiveInboxCommand::class, $chatId), []],
            'unarchive' => [ReaderActionAddress::of(UnarchiveInboxCommand::class, $chatId), []],
            'share file' => [ReaderActionAddress::of(ShareUploadCommand::class, $chatId, $file), []],
            'delete file' => [ReaderActionAddress::of(DeleteUploadCommand::class, $chatId, $file), []],
            'change message' => [
                ReaderActionAddress::of(UpdateMessageCommand::class, $chatId, $message),
                ['body' => 'See it'],
            ],
            'delete message' => [ReaderActionAddress::of(DeleteMessageCommand::class, $chatId, $message), []],
            'rename' => [ReaderActionAddress::of(RenameInboxCommand::class, $chatId), ['label' => 'Ours']],
            'delete' => [ReaderActionAddress::of(DeleteInboxCommand::class, $chatId), []],
        ];
    }

    /**
     * A user who came into the chat with the access.
     */
    private function memberOf(string $chatId, InboxAccess $access): User
    {
        $member = $this->newActor();

        $this->dispatch(new AddInboxMemberCommand($chatId, $member->actorId(), $access));

        return $member;
    }
}
