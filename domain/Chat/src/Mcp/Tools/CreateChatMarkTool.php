<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('chat_marks_create')]
#[Description('chat.mcp.tools.create_mark.description')]
final class CreateChatMarkTool extends CommandTool
{
    protected string $command = CreateChatMarkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description(__('chat.mcp.tools.create_mark.inbox.description'))->required(),
            'type' => $schema->string()
                ->enum([ChatMarkType::Working->value])
                ->description(__('chat.mcp.tools.create_mark.type.description'))
                ->required(),
            'subject' => $schema->string()->description(__('chat.mcp.tools.create_mark.subject.description')),
        ];
    }

    /**
     * The command for a Working mark; any other kind is the journal's own and is refused.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $command = parent::commandFor($request);
        $isWorking = $command instanceof CreateChatMarkCommand && $command->data->type->is(ChatMarkType::Working);

        if (! $isWorking) {
            throw ChatMarkRefused::systemType();
        }

        return $command;
    }
}
