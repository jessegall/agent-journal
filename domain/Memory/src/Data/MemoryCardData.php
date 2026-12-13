<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Enums\Icon;
use App\Http\Data\PageComponentData;
use App\Http\Data\ReaderStateData;
use App\Http\Data\RecordCardData;
use App\Http\Enums\RecordCardStatus;
use App\Http\Enums\StateTone;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a memory: its number and the start of its text, with the whole text under it.
 */
#[TypeScript]
final class MemoryCardData extends RecordCardData
{
    private const string BODY = 'exports/MemoryCardBody';

    private const int TITLE_LENGTH = 80;

    public function __construct(
        string $label,
        string $title,
        ReaderStateData $badge,
        RecordCardStatus $status,
        string $href,
        public readonly string $text,
    ) {
        $body = PageComponentData::ofPage(self::class, self::BODY);

        parent::__construct($label, $title, Icon::Bulb, $badge, $status, $href, $body);
    }

    /**
     * The card of the memory.
     */
    public static function fromMemory(Memory $memory): self
    {
        $isFaded = $memory->status->isEnded();
        $badgeLabel = $isFaded ? __('memory.card.from_memory.faded') : __('memory.card.from_memory.weight', ['weight' => $memory->weight]);
        $badgeTone = $isFaded ? StateTone::Quiet : StateTone::Good;
        $badge = ReaderStateData::from(['label' => $badgeLabel, 'tone' => $badgeTone]);
        $status = $isFaded ? RecordCardStatus::Ended : RecordCardStatus::Open;
        $title = Str::limit($memory->text, self::TITLE_LENGTH);
        $href = route('memories.show', $memory->id);

        return new self(
            __('memory.card.from_memory.label', ['number' => $memory->number]),
            $title,
            $badge,
            $status,
            $href,
            $memory->text,
        );
    }
}
