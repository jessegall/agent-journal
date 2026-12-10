<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Takes a mark away from its chat.')]
final class DeleteChatMarkTool extends CommandTool
{
    protected string $name = 'chat_marks_delete';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'mark' => $schema->string()->description('The id of the mark.')->required(),
        ];
    }

    /**
     * Makes the command that deletes the chat mark.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteChatMarkCommand($actor->getKey(), $request->string('mark')->toString());
    }
}
