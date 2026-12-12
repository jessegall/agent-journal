<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates an inbox, with its first members.')]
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
            'label' => $schema->string()->description('The inbox\'s label.')->required(),
            'members' => $schema->array()->items($schema->string())->description('The ids of the actors in the inbox from the start.'),
        ];
    }
}
