<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Inboxes\Data\MessageReactionData;
use Domain\Inboxes\Enums\Reaction;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;

/**
 * A tool about one reaction to one message: its input names the inbox, the message and the emoji.
 */
abstract class MessageReactionTool extends CommandTool
{
    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        $reactions = array_column(Reaction::cases(), 'value');

        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'message' => $schema->string()->description('The id of the message.')->required(),
            'reaction' => $schema->string()->enum($reactions)->description('The emoji.')->required(),
        ];
    }

    /**
     * The id of the inbox the request names.
     */
    protected static function inboxIdOf(Request $request): string
    {
        return $request->string('inbox')->toString();
    }

    /**
     * The id of the message the request names.
     */
    protected static function messageIdOf(Request $request): string
    {
        return $request->string('message')->toString();
    }

    /**
     * The reaction the request names.
     */
    protected static function reactionOf(Request $request): MessageReactionData
    {
        $reaction = Reaction::from($request->string('reaction')->toString());

        return new MessageReactionData($reaction);
    }
}
