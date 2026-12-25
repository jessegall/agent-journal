<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat a new automation can stand in, with the mark of the agent that works there.
 */
#[TypeScript]
final class AutomationStartPlaceData extends JournalData
{
    /**
     * @param  string  $place  the chat, as an automation names the record it stands in
     * @param  string  $inboxId
     * @param  string  $label
     * @param  DriverMarkData  $mark
     */
    public function __construct(
        public readonly string $place,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $label,
        public readonly DriverMarkData $mark,
    ) {}
}
