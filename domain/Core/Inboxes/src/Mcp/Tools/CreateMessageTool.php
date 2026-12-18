<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.create_message.description')]
final class CreateMessageTool extends CommandTool implements LabelledTool
{
    protected string $name = 'messages_create';

    protected string $command = CreateMessageCommand::class;

    #[Override]
    public function label(): string
    {
        return __('inboxes.mcp.tools.create_message.label');
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.inbox.description'))
                ->required(),
            'body' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.body.description'))
                ->required(),
            'repliesToMessage' => $schema->string()->description(
                __('inboxes.mcp.tools.create_message.replies_to_message.description'),
            ),
        ];
    }
}
