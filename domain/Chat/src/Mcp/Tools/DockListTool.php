<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalReadTool;
use Domain\Chat\Support\Docking\DockPager;
use Domain\Chat\Support\DockRequestValidator;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * dock_list: the placements of the caller's conversation with only their safe facts, as journal dock list prints them.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('dock_list')]
#[Description('The records docked above your conversation: placement id, type, source id, title and state, never a card body. Give chat (the inbox id of the chat) when you are in several chats.')]
final class DockListTool extends JournalReadTool
{
    public function __construct(private readonly DockRequestValidator $requests, private readonly DockPager $listing) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'chat' => $this->optionalRecordIdArgument($schema),
            'limit' => $this->wholeNumberArgument($schema, DockPager::LARGEST_CARD_LIMIT),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $inbox = $this->requests->selectedInbox($arguments->optionalString('chat'));

        $largest = DockPager::LARGEST_CARD_LIMIT;
        $limit = $arguments->positiveIntegerOr('limit', $largest, $largest);
        $listed = $this->listing->of($inbox, $limit);

        return ToolResult::succeeded($listed);
    }
}
