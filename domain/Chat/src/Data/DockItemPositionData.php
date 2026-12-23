<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\ChronologicalPosition;
use Domain\Chat\Models\ChatMark;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chat entry of a docked card and its position among the other entries.
 */
#[TypeScript]
final class DockItemPositionData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $entryId,
        public readonly string $position,
    ) {}

    /**
     * The position of the card's record mark.
     */
    public static function ofMark(ChatMark $mark): self
    {
        return new self($mark->id, ChronologicalPosition::of($mark)->toText());
    }
}
