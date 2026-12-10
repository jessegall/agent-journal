<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Data\DockReplyData;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\DockRequestValidator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[Name('dock_add')]
#[DispatchesCommand(DockSourceCommand::class)]
#[Description('Dock a record above your conversation, for both sides of it: give type and id, and chat (the inbox id of the chat) when you are in several chats. Answers added or present with the placement id.')]
final class DockAddTool extends JournalWriteTool
{
    public function __construct(private readonly DockRequestValidator $requests) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->max(64)->required(),
            'id' => $schema->string()->max(255)->required(),
            'chat' => $this->optionalRecordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): DockSourceCommand
    {
        $chat = $this->requests->selectedInbox($arguments->optionalString('chat'))->id;
        $type = $arguments->text('type');
        $id = $arguments->text('id');

        return new DockSourceCommand($chat, new DockIdentity($type, $id));
    }

    /**
     * @param  Option<DockResult>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandReply = $replied->get();

        return ToolResult::succeeded(DockReplyData::from($commandReply));
    }
}
