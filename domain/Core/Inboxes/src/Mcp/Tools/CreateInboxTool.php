<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.create_inbox.description')]
final class CreateInboxTool extends CommandTool
{
    protected string $name = 'inboxes_create';

    protected string $command = CreateInboxCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'label' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_inbox.label.description'))
                ->required(),
            'members' => $schema->array()
                ->items($schema->string())
                ->description(__('inboxes.mcp.tools.create_inbox.members.description')),
        ];
    }
}
