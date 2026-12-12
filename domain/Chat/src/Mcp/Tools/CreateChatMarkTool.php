<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Draws a mark in a chat about what you are doing.')]
final class CreateChatMarkTool extends CommandTool
{
    protected string $name = 'chat_marks_create';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the chat\'s inbox.')->required(),
            'type' => $schema->string()->enum(ChatMarkType::class)->description('What you are doing.')->required(),
            'subject' => $schema->string()->description('What it is about, such as a tool or a file.'),
        ];
    }

    /**
     * Makes the command that creates the chat mark.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $inboxId = $request->string('inbox')->toString();
        $type = $request->string('type')->toString();
        $subject = $request->string('subject')->toString();
        $data = CreateChatMarkData::validateAndCreate(['type' => $type, 'subject' => $subject]);

        return new CreateChatMarkCommand($actor->getKey(), $inboxId, $data, None::create());
    }
}
