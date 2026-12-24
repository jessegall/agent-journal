<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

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
     * @param  string  $explanation
     */
    public function __construct(
        public readonly Option $type = new None(),
        public readonly Option $localTime = new None(),
        public readonly Option $timezone = new None(),
        public readonly Option $repeat = new None(),
        public readonly Option $phrase = new None(),
        public readonly Option $actorId = new None(),
        public readonly Option $source = new None(),
        #[MapInputName('key')]
        public readonly Option $eventKey = new None(),
        public readonly Option $subject = new None(),
        public readonly Option $target = new None(),
        public readonly Option $command = new None(),
        public readonly int $everyMinutes = 0,
        public readonly string $explanation = '',
    ) {}
}
