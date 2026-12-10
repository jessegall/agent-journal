<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\DockReplyData;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\DockRequestValidator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(true)]
#[Name('dock_remove')]
#[DispatchesCommand(UndockSourceCommand::class)]
#[Description('Undock a entry from your conversation, named with the type and source id dock_list gave it; the record itself stays. Answers removed, or unavailable when nothing was there.')]
final class DockRemoveTool extends JournalWriteTool
{
    public function __construct(private readonly DockRequestValidator $requests) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'entry_id' => $this->recordIdArgument($schema),
            'type' => $schema->string()->max(64)->required(),
            'source_id' => $schema->string()->max(255)->required(),
            'chat' => $this->optionalRecordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): UndockSourceCommand
    {
        $chat = $this->requests->selectedInbox($arguments->optionalString('chat'))->id;
        $entryId = $arguments->ulid('entry_id');
        $type = $arguments->text('type');
        $sourceId = $arguments->text('source_id');

        return new UndockSourceCommand($chat, $entryId, new DockIdentity($type, $sourceId));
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
