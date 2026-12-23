<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\KeptByEveryProfile;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[KeptByEveryProfile]
#[Name('dock_items_close')]
#[UseWords('chat.mcp.tools.close_dock_item.done')]
#[Description('chat.mcp.tools.close_dock_item.description')]
final class UndockItemTool extends CommandTool
{
    protected string $command = UndockItemCommand::class;

    public function __construct(
        private readonly RecordTypeRegistry $types,
        private readonly CurrentInbox $currentInbox,
    ) {}

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'record' => $schema->string()
                ->description(__('chat.mcp.tools.close_dock_item.record.description'))
                ->required(),
        ];
    }

    #[Override]
    protected function commandFor(Request $request): Command
    {
        $inboxId = $this->currentInbox->shownId()->getOrThrow(DockItemRefused::noChat());
        $record = $this->types->referenceOf($request->string('record')->toString());

        $item = DockItem::query()
            ->openIn($inboxId)
            ->forRecordIn($inboxId, $record)
            ->option()
            ->getOrThrow(DockItemRefused::notDocked());

        return new UndockItemCommand($inboxId, $item->id, UndockItemData::from($request));
    }
}
