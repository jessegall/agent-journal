<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Enums\ChatMarkType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Draws a mark in a chat about what you are doing.')]
final class CreateChatMarkTool extends CommandTool
{
    protected string $name = 'chat_marks_create';

    protected string $command = CreateChatMarkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the chat\'s inbox.')->required(),
            'type' => $schema->string()->enum(ChatMarkType::class)->description('What you are doing.')->required(),
            'subject' => $schema->string()->description('What it is about, such as a tool or a file.'),
        ];
    }
}
