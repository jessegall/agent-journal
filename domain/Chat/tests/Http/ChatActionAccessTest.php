<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Http\Actions\ReaderActionAddress;
use App\Models\User;
use Domain\Chat\Commands\AddFavoriteChat\AddFavoriteChatCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\RemoveFavoriteChat\RemoveFavoriteChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Data\ChatActionsData;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Commands\HideInbox\HideInboxCommand;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Domain\Core\Inboxes\Commands\UnarchiveInbox\UnarchiveInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Who may run each action a page of the chats offers.
 */
#[Tests(ChatActionsData::class)]
final class ChatActionAccessTest extends EngineTestCase
{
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
            'share file' => [ReaderActionAddress::of(UpdateUploadCommand::class, $chatId, $file), []],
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
