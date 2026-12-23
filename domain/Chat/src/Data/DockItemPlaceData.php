<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Models\ChatMark;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The place of a docked card in the chat itself: the entry it is shown at, and where that stands among the others.
 */
#[TypeScript]
final class DockItemPlaceData extends JournalData
{
    public function __construct(
        public readonly string $entryId,
        public readonly string $position,
    ) {}

    /**
     * The place the mark of the card's record has.
     */
    public static function ofMark(ChatMark $mark): self
    {
        return new self($mark->id, ChronologicalPosition::of($mark)->toText());
    }
}
