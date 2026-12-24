<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\JournalLinks\Data\Contract\PreviewResponseData;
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
     * @param  CarbonImmutable  $until  when it stops working
     */
    public function __construct(
        public readonly string $journal,
        public readonly string $label,
        public readonly CarbonImmutable $until,
    ) {}

    /**
     * What the other journal answered, its names made safe to show.
     */
    public static function fromPreviewResponseData(PreviewResponseData $response): self
    {
        return new self($response->journal->safeName(), OutsideName::of($response->label), $response->until);
    }
}
