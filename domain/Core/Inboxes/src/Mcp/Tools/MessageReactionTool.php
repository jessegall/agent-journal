<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Override;

/**
 * A tool about one reaction to one message: its input names the inbox, the message and the emoji.
 */
abstract class MessageReactionTool extends CommandTool
{
    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $reactions = array_column(Reaction::cases(), 'value');

        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'message' => $schema->string()->description('The id of the message.')->required(),
            'reaction' => $schema->string()->enum($reactions)->description('The emoji.')->required(),
        ];
    }
}
