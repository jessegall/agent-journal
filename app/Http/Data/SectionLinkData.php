<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\LinkNoteTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link to one section of a page: its label, address, whether it is the open one, and a short note shown at its end.
 */
#[TypeScript]
final class SectionLinkData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
        public readonly string|null $note,
        public readonly LinkNoteTone|null $noteTone,
    ) {}

    /**
     * A link without a note.
     */
    public static function of(string $label, string $href, bool $isCurrent): self
    {
        return self::from(['label' => $label, 'href' => $href, 'isCurrent' => $isCurrent, 'note' => null, 'noteTone' => null]);
    }

    /**
     * The same link with a note at its end.
     */
    public function withNote(string $note, LinkNoteTone $tone): self
    {
        return self::from([...$this->toArray(), 'note' => $note, 'noteTone' => $tone]);
    }
}
