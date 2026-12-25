<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonInterface;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a log as a timeline shows it: the id it keeps while lines come and go, when and by whom it was written,
 * its text and whether it is important.
 */
#[TypeScript]
final class TimelineEntryData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonInterface $writtenAt,
        public readonly string $writer,
        public readonly string $text,
        public readonly bool $isImportant,
    ) {}

    /**
     * The entry someone wrote at the time.
     */
    public static function of(
        string $id,
        CarbonInterface $writtenAt,
        string $writer,
        string $text,
        bool $isImportant,
    ): self {
        return self::from([
            'id' => $id,
            'writtenAt' => $writtenAt,
            'writer' => $writer,
            'text' => $text,
            'isImportant' => $isImportant,
        ]);
    }
}
