<?php

declare(strict_types=1);

namespace Domain\TestExtension\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\ToolUse;
use App\Engine\Drivers\Enums\ToolType;
use App\Mcp\JournalTool;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[ToolUse(ToolType::Read)]
#[Name('test_notes_read_chats')]
#[Description('test_extension.tools.read_chats.description')]
final class ReadChatsTool extends JournalTool
{
    /**
     * The most messages one call reads, over all the chats.
     */
    private const int MOST_MESSAGES = 50;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'chats' => $schema->array()
                ->items($schema->string())
                ->description(__('test_extension.tools.read_chats.chats'))
                ->required(),
        ];
    }

    /**
     * The newest words of the chats the caller is in, one message a line.
     */
    public function handle(Request $request, CurrentActor $current, InboxesApi $inboxes): Response
    {
        $filters = MessageFilters::inInbox($this->chatIdsOf($request))
            ->forActor($current->actor())
            ->last(self::MOST_MESSAGES);

        $messages = $inboxes->findMessages($filters);

        if ($messages->isEmpty()) {
            return Response::text(__('test_extension.tools.read_chats.nothing'));
        }

        return Response::text($messages->map(static fn (MessageContract $message): string => $message->body)->implode("\n"));
    }

    /**
     * The chats the call names, at most twenty.
     *
     * @param  Request  $request
     * @return list<string>
     */
    private function chatIdsOf(Request $request): array
    {
        $request->validate(['chats' => ['array', 'max:20']]);

        $given = $request->array('chats');
        $texts = array_filter($given, is_string(...));

        return array_values($texts);
    }
}
