<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Records\Attributes\RecordReferenceText;
use App\Engine\Records\RecordTypeRegistry;
use Domain\Chat\Attributes\DockableRecord;
use Illuminate\Container\Container;
use Laravel\Mcp\Request;
use Override;

/**
 * The record to dock in a chat, and whether its card waits for the user.
 */
final class CreateDockItemData extends JournalData
{
    public function __construct(
        #[RecordReferenceText, DockableRecord]
        public readonly string $record,
        public readonly bool $isWaiting = false,
    ) {}

    /**
     * The record the tool names by its type and number or id, as its reference.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        $record = Container::getInstance()->make(RecordTypeRegistry::class)->referenceOf($request->string('record')->toString());

        return self::validateAndCreate([
            'record' => $record->toText(),
        ]);
    }
}
