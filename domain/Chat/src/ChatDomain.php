<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use App\Engine\Sessions\Events\HookCalled;
use App\Http\Enums\Icon;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkHandler;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkHandler;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Listeners\MarkHookCall;
use Domain\Chat\Mcp\Tools\CreateChatMarkTool;
use Domain\Chat\Mcp\Tools\DeleteChatMarkTool;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Models\Message;

/**
 * The Chat domain: an inbox drawn as a chat, with the marks of what its actors are doing. The one way in for every
 * other part.
 */
final readonly class ChatDomain implements Domain
{
    public function __construct(private CommandBus $commands, private InboxesDomain $inboxes) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [InboxesDomain::class];
    }

    public function handlers(): array
    {
        return [
            CreateChatMarkHandler::class,
            DeleteChatMarkHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateChatMarkTool::class,
            DeleteChatMarkTool::class,
        ];
    }

    public function listeners(): array
    {
        return [HookCalled::class => [MarkHookCall::class]];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return [];
    }

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('chats.index', 'Chats', Icon::Speech),
        );
    }

    // ----------[ Reads ]----------

    /**
     * The chat of an inbox: its messages and marks in the order they happened, oldest first.
     *
     * @return list<ChatEntryData>
     */
    public function entriesOf(string $inboxId): array
    {
        $inbox = $this->inboxes->findOrFail($inboxId);
        $messages = $this->inboxes->messagesOf($inbox)->map(self::entryOfMessage(...))->all();
        $marks = ChatMark::query()->inInbox($inboxId)->get()->map(self::entryOfMark(...))->all();

        $entries = [
            ...$messages,
            ...$marks,
        ];

        usort($entries, self::earlierFirst(...));

        return $entries;
    }

    // ----------[ Writes ]----------

    /**
     * Creates a chat mark.
     */
    public function createMark(Actor $actor, CreateChatMarkData $data): ChatMarkResource
    {
        return $this->commands->dispatch(new CreateChatMarkCommand($actor->getKey(), $data));
    }

    /**
     * Deletes the chat mark.
     */
    public function deleteMark(Actor $actor, string $markId): void
    {
        $this->commands->dispatch(new DeleteChatMarkCommand($actor->getKey(), $markId));
    }

    // ----------[ Internals ]----------

    /**
     * Makes a chat entry of a message.
     */
    private static function entryOfMessage(Message $message): ChatEntryData
    {
        $at = (string) $message->created_at?->toIso8601String();

        return new ChatEntryData($message->id, ChatEntryType::Message, $message->actor_id, $message->body, $at);
    }

    /**
     * Makes a chat entry of a mark.
     */
    private static function entryOfMark(ChatMark $mark): ChatEntryData
    {
        return $mark->asEntry();
    }

    /**
     * Compares two entries by time, then by id, the earlier first.
     */
    private static function earlierFirst(ChatEntryData $one, ChatEntryData $other): int
    {
        return [
            $one->at,
            $one->id,
        ] <=> [
            $other->at,
            $other->id,
        ];
    }
}
