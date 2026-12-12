<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Writes a message in an inbox.')]
final class CreateMessageTool extends CommandTool implements LabelledTool
{
    protected string $name = 'messages_create';

    protected string $command = CreateMessageCommand::class;

    #[Override]
    public function label(): string
    {
        return 'Wrote a message';
    }

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'body' => $schema->string()->description('The text of the message.')->required(),
        ];
    }
}
