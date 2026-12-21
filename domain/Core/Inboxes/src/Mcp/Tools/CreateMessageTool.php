<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\SharedInboxResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('messages_create')]
#[Description('inboxes.mcp.tools.create_message.description')]
#[UseWords('inboxes.mcp.tools.create_message.done')]
final class CreateMessageTool extends CommandTool
{
    protected string $command = CreateMessageCommand::class;

    public function __construct(private readonly SharedInboxResolver $inboxes) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'to' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.to.description'))
                ->required(),
            'body' => $schema->string()
                ->description(__('inboxes.mcp.tools.create_message.body.description'))
                ->required(),
            'repliesToMessage' => $schema->string()->description(
                __('inboxes.mcp.tools.create_message.replies_to_message.description'),
            ),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        CreateMessageData::from($request);

        $inboxId = $this->inboxes->inboxIdOf($request->string('to')->toString());

        $arguments = [
            ...$request->all(),
            'inbox' => $inboxId,
        ];

        return parent::commandFor(new Request($arguments));
    }
}
