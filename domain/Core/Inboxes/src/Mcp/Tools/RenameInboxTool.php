<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RenameInbox\RenameInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('inboxes_rename')]
#[Description('inboxes.mcp.tools.rename_inbox.description')]
final class RenameInboxTool extends CommandTool
{
    protected string $command = RenameInboxCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.rename_inbox.inbox.description'))
                ->required(),
            'label' => $schema->string()
                ->description(__('inboxes.mcp.tools.rename_inbox.label.description'))
                ->required(),
        ];
    }
}
