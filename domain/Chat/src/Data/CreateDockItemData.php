<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Records\Attributes\RecordReferenceText;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Chat\Attributes\RecordWithCard;
use Domain\Chat\Docking\Contracts\Dockable;
use Illuminate\Container\Container;
use Laravel\Mcp\Request;
use Override;

/**
 * The record to dock in a chat, and whether its card waits for the user.
 */
final class CreateDockItemData extends CommandData
{
    public function __construct(
        #[RecordReferenceText, RecordWithCard]
        public readonly string $record,
        #[ChildValue]
        public readonly DockItemWaitingData $state = new DockItemWaitingData(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $record, DockItemWaitingData $state = new DockItemWaitingData()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The card of a dockable: its record, and whether it waits for you.
     */
    public static function fromDockable(Dockable $dockable): self
    {
        $state = DockItemWaitingData::from(['isWaiting' => $dockable->isWaiting()]);

        return self::new($dockable->record()->toText(), $state);
    }

    /**
     * The record the tool names by its type and number or id, as its reference.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $record = Container::getInstance()
            ->make(RecordTypeRegistry::class)
            ->referenceOf($request->string('record')->toString());

        return self::validateAndCreate(['record' => $record->toText()]);
    }
}
