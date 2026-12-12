<?php

declare(strict_types=1);

namespace Domain\Autofill\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\DialogDraftStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;

/**
 * The drafter's answer to a draft: the values it gave, or why it was refused.
 */
final class UpdateDraftData extends JournalData
{
    /**
     * @param  list<DraftValueData>  $values
     */
    public function __construct(
        public readonly DialogDraftStatus $status,
        #[DataCollectionOf(DraftValueData::class)]
        public readonly array $values = [],
        public readonly string|Optional $refusal = new Optional(),
    ) {}

    /**
     * The answer that fills the draft with the values.
     *
     * @param  list<DraftValueData>  $values
     * @return self
     */
    public static function filled(array $values): self
    {
        return self::from(['status' => DialogDraftStatus::Filled, 'values' => $values]);
    }

    /**
     * The answer that refuses the draft, with why.
     */
    public static function refused(string $refusal): self
    {
        return self::from(['status' => DialogDraftStatus::Refused, 'refusal' => $refusal]);
    }
}
