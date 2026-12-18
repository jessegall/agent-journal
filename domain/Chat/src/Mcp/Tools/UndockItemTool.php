<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\RecordTypeRegistry;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Enums\DockItemCloser;
use Domain\Chat\Exceptions\DockItemRefused;
use Domain\Chat\Models\DockItem;
use Domain\Core\Agents\CurrentInbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('chat.mcp.tools.close_dock_item.description')]
final class UndockItemTool extends CommandTool
{
    protected string $name = 'dock_items_close';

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
        $inboxId = $this->currentInbox->id()->getOrThrow(DockItemRefused::noChat());
        $record = $this->types->referenceOf($request->string('record')->toString());

        $item = DockItem::query()
            ->openIn($inboxId)
            ->forRecordIn($inboxId, $record)
            ->option()
            ->getOrThrow(DockItemRefused::notDocked());

        $data = UndockItemData::from(['version' => $item->version, 'closer' => DockItemCloser::Agent]);

        return new UndockItemCommand($inboxId, $item->id, $data);
    }
}
