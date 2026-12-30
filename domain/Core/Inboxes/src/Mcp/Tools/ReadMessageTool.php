<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Some;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\CommandTool;
use App\Mcp\ToolReceipt;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Core\Inboxes\Support\OutsiderLabels;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysAvailable]
#[Name('messages_read')]
#[Policy(Inbox::class, Authorize::Read)]
#[SafeWithOutsiders(chatField: new Some('inbox'))]
#[Description('inboxes.mcp.tools.read_message.description.opens_a_message')]
final class ReadMessageTool extends CommandTool
{
    protected string $command = ReadMessageCommand::class;

    public function __construct(private readonly OutsiderLabels $outsiders) {}

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.description.message'))
                ->required(),
        ];
    }

    /**
     * The whole message, without its empty fields.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof MessageResource);

        $outside = $this->outsiders->labelOf($result->actorId)
            ->map(static fn (string $label): array => ['outside' => $label])
            ->getOrElse([]);

        return [...$outside, ...ToolReceipt::filledFieldsOf($result)];
    }
}
