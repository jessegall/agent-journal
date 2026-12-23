<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\RecordReaderData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process open in the panel beside a chat: its head, and what its card shows with all it printed.
 */
#[TypeScript]
final class ChatProcessData extends JournalData
{
    /**
     * @param  RecordReaderData  $reader
     * @param  Option<CommandCardData>  $card  none once the process is no longer kept
     */
    public function __construct(
        public readonly RecordReaderData $reader,
        public readonly Option $card,
    ) {}
}
