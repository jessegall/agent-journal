<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysAvailable]
#[RequiresSkill('pins')]
#[Name('chat_pins_create')]
#[UseWords('chat.mcp.tools.create_pin.done')]
#[Description('chat.mcp.tools.create_pin.description')]
final class CreateChatPinTool extends CommandTool
{
    protected string $command = CreateChatPinCommand::class;

    public function __construct(private readonly CurrentInbox $currentInbox) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()
                ->description(__('chat.mcp.tools.create_pin.text.description'))
                ->required(),
            'destination' => $schema->string()
                ->description(__('chat.mcp.tools.create_pin.destination.description'))
                ->required(),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        $inboxId = $this->currentInbox->shownId()->getOrThrow(ChatPinRefused::noChat());
        $data = CreateChatPinData::from($request);

        return new CreateChatPinCommand($inboxId, $data);
    }
}
