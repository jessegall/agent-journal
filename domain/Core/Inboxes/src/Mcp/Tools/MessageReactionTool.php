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
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.message_reaction.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.message_reaction.description'))
                ->required(),
            'reaction' => $schema->string()
                ->enum($reactions)
                ->description(__('inboxes.mcp.tools.message_reaction.reaction.description'))
                ->required(),
        ];
    }
}
