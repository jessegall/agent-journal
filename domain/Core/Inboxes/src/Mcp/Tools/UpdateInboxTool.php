<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateInbox\UpdateInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.update_inbox.description')]
final class UpdateInboxTool extends CommandTool
{
    protected string $name = 'inboxes_update';

    protected string $command = UpdateInboxCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_inbox.inbox.description'))
                ->required(),
            'label' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_inbox.label.description'))
                ->required(),
        ];
    }
}
