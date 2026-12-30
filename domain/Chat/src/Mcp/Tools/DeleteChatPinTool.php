<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\AlwaysAvailable;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Models\ChatPin;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysAvailable]
#[RequiresSkill('pins')]
#[Name('chat_pins_delete')]
#[UseWords('chat.mcp.tools.delete_pin.done')]
#[Description('chat.mcp.tools.delete_pin.description')]
final class DeleteChatPinTool extends CommandTool
{
    protected string $command = DeleteChatPinCommand::class;

    public function __construct(private readonly CurrentInbox $currentInbox) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'destination' => $schema->string()
                ->description(__('chat.mcp.tools.delete_pin.destination.description'))
                ->required(),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        $inboxId = $this->currentInbox->shownId()->getOrThrow(ChatPinRefused::noChat());
        $destination = $request->string('destination')->trim()->toString();

        $pin = ChatPin::query()->opening($inboxId, $destination)->option()->getOrThrow(ChatPinRefused::notPinned());

        return new DeleteChatPinCommand($inboxId, $pin->id);
    }
}
