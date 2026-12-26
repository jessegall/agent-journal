<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordReaderData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The head of one child agent of a chat, open in the panel beside it: what it is and does now. It stands above each of
 * its tabs, which bring their own data.
 */
#[TypeScript]
final class StartedAgentData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $name
     * @param  Option<string>  $parentName  none once the agent that started it was deleted
     * @param  RecordReaderData  $reader
     * @param  Option<PageActionData>  $stop  none for a child agent that is still, or only its driver can stop
     * @param  Option<StartedAgentNowData>  $now  none once the child agent finishes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Option $parentName,
        public readonly RecordReaderData $reader,
        public readonly Option $stop,
        public readonly Option $now,
    ) {}
}
