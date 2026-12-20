<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\SystemLog\Resources\SystemLogEntryResource;
use App\Http\Enums\StateTone;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of the system log: what was logged, its severity in a word and a colour, and the address of its details.
 */
#[TypeScript]
final class SystemLogItemData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $message,
        public readonly string $severityLabel,
        public readonly StateTone $severityTone,
        public readonly int $timesLogged,
        public readonly Carbon $lastLoggedAt,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}

    /**
     * The line of the entry.
     */
    public static function fromSystemLogEntryResource(SystemLogEntryResource $entry): self
    {
        return self::from([
            'id' => $entry->id,
            'message' => $entry->message,
            'severityLabel' => $entry->severity->label(),
            'severityTone' => $entry->severity->tone(),
            'timesLogged' => $entry->timesLogged,
            'lastLoggedAt' => $entry->lastLoggedAt,
            'href' => route('settings.system-log.show', $entry->id),
        ]);
    }

    /**
     * The line marked as the one whose details are open.
     */
    public function opened(): self
    {
        return clone ($this, ['isOpen' => true]);
    }
}
