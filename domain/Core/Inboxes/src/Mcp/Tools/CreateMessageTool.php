<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\SharedInboxResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.create_message.description')]
final class CreateMessageTool extends CommandTool
{
    protected string $name = 'messages_create';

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
        $inboxId = $this->inboxes->inboxIdOf($request->string('to')->toString());

        $arguments = [
            ...$request->all(),
            'inbox' => $inboxId,
        ];

        return parent::commandFor(new Request($arguments));
    }
}
