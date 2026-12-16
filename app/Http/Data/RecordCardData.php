<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Contextual;
use App\Engine\Data\JournalData;
use App\Enums\Icon;
use App\Http\Enums\RecordCardStatus;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the card of any record shows: what it is called, its title, its icon, its status with the badge that shows it, and the address of its page. A
 * card with a part of its own under the title extends it and names the component that draws that part.
 */
#[TypeScript]
class RecordCardData extends JournalData implements Contextual
{
    public function __construct(
        public readonly string $label,
        public readonly string $title,
        public readonly Icon $icon,
        public readonly ReaderStateData $badge,
        public readonly RecordCardStatus $status,
        public readonly string $href,
        public readonly PageComponentData|Optional $body = new Optional(),
        public readonly string|null $contextMenu = null,
    ) {}

    /**
     * The card with the mark of its record's menu.
     */
    public function withContextMenu(string $mark): static
    {
        return clone ($this, ['contextMenu' => $mark]);
    }

    /**
     * The same card without a menu of its own, for a frame whose menu holds the record's already.
     */
    public function withoutContextMenu(): static
    {
        return clone ($this, ['contextMenu' => null]);
    }

    /**
     * The same card, opening the address.
     */
    public function withHref(string $href): static
    {
        return clone ($this, ['href' => $href]);
    }
}
