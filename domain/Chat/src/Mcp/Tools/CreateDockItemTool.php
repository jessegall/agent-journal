<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\Attributes\KeptByEveryProfile;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[KeptByEveryProfile]
#[Name('dock_items_create')]
#[UseWords('chat.mcp.tools.create_dock_item.done')]
#[Description('chat.mcp.tools.create_dock_item.description')]
final class CreateDockItemTool extends CommandTool
{
    protected string $command = CreateDockItemCommand::class;

    public function __construct(private readonly CurrentInbox $currentInbox) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'record' => $schema->string()
                ->description(__('chat.mcp.tools.create_dock_item.record.description'))
                ->required(),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        $inboxId = $this->currentInbox->shownId()->getOrThrow(DockItemRefused::noChat());
        $data = CreateDockItemData::from($request);

        return new CreateDockItemCommand($inboxId, $data);
    }
}
