<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes an inbox with its members and messages.')]
final class DeleteInboxTool extends CommandTool
{
    protected string $name = 'inboxes_delete';

    protected string $command = DeleteInboxCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
        ];
    }
}
