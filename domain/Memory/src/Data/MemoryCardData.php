<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Data\RecordCardValueData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Memory\Enums\MemoryStatus;
use Domain\Memory\Models\Memory;
use Illuminate\Support\Str;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a memory: its number and the start of its text, with the whole text under it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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
        $isFaded = $memory->status->is(MemoryStatus::Faded);

        $badgeTone = $isFaded ? StateTone::Quiet : StateTone::Good;

        $badge = ReaderStateData::from([
            'label' => $memory->standing(),
            'tone' => $badgeTone,
        ]);

        $status = $isFaded ? RecordCardStatus::Ended : RecordCardStatus::Open;

        $card = new self(
            __('memory.card.from_memory.label', ['number' => $memory->number]),
            Str::limit($memory->text, self::TITLE_LENGTH),
            $badge,
            $status,
            route('memories.show', $memory->id),
            $memory->text,
        );

        return $card->withValue(RecordCardValueData::text($memory->standing()));
    }
}
