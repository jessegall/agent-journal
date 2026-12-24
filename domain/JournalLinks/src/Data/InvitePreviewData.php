<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Data\Contract\PreviewAnswerData;
use Domain\JournalLinks\Support\OutsideName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The invite in a pasted link, as it is shown before joining.
 */
#[TypeScript]
final class InvitePreviewData extends JournalData
{
    /**
     * @param  string  $journal
     * @param  string  $label  the name of the chat
     * @param  string  $until  when it stops working, in ISO 8601
     */
    public function __construct(
        public readonly string $journal,
        public readonly string $label,
        public readonly string $until,
    ) {}

    /**
     * What the other journal answered, its names made safe to show.
     */
    public static function fromAnswer(PreviewAnswerData $answer): self
    {
        return new self(
            $answer->journal->safeName(),
            OutsideName::of($answer->label),
            CarbonImmutable::parse($answer->until)->toIso8601String(),
        );
    }
}
