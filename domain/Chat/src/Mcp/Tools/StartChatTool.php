<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartChatData;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name(StartChatTool::NAME)]
#[UseWords('chat.mcp.tools.start_chat.done')]
#[Description('chat.mcp.tools.start_chat.description')]
#[MostQueries(89, 'it makes an agent with its chat and first run, of which every domain is told', alike: 5)]
final class StartChatTool extends CommandTool
{
    public const string NAME = 'chats_create';

    protected string $command = StartChatCommand::class;

    public function __construct(private readonly CurrentInbox $currentInbox) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('chat.mcp.tools.start_chat.title.description'))->required(),
            'message' => $schema->string()
                ->description(__('chat.mcp.tools.start_chat.message.description'))
                ->required(),
            'model' => $schema->string()->description(__('chat.mcp.tools.start_chat.model.description')),
            'effort' => $schema->string()->description(__('chat.mcp.tools.start_chat.effort.description')),
            'project' => $schema->string()->description(__('chat.mcp.tools.start_chat.project.description')),
            'profile' => $schema->string()->description(__('chat.mcp.tools.start_chat.profile.description')),
            'machine' => $schema->string()->description(__('chat.mcp.tools.start_chat.machine.description')),
            'requestKey' => $schema->string()->description(__('chat.mcp.tools.start_chat.key.description')),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        $inboxId = $this->currentInbox->id()->getOrThrow(ChatStartRefused::withoutUser());

        return new StartChatCommand($inboxId, StartChatData::from($request));
    }
}
