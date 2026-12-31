<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Enums\TriggerType;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What is known so far of when a draft runs, with none for every field that is still to be filled in.
 */
#[TypeScript]
final class DraftTriggerData extends JournalData
{
    /**
     * @param  Option<TriggerType>  $type
     * @param  Option<string>  $localTime
     * @param  Option<string>  $timezone
     * @param  Option<RepeatData>  $repeat
     * @param  Option<string>  $phrase
     * @param  Option<string>  $actorId
     * @param  Option<string>  $source
     * @param  Option<string>  $eventKey
     * @param  Option<string>  $subject
     * @param  Option<string>  $target
     * @param  Option<string>  $command
     * @param  int  $everyMinutes
     * @param  array<string, mixed>  $condition
     * @param  Option<string>  $explanation
     */
    public function __construct(
        public readonly Option $type,
        public readonly Option $localTime,
        public readonly Option $timezone,
        public readonly Option $repeat,
        public readonly Option $phrase,
        public readonly Option $actorId,
        public readonly Option $source,
        #[MapInputName('key')]
        public readonly Option $eventKey,
        public readonly Option $subject,
        public readonly Option $target,
        public readonly Option $command,
        public readonly int $everyMinutes = 0,
        #[RawData('the values of the condition of its event, as the form edits them')]
        public readonly array $condition = [],
        public readonly Option $explanation = new None(),
    ) {}
}
