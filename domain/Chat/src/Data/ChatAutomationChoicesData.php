<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The choices the composer can use to interpret an automation sentence.
 */
#[TypeScript]
final class ChatAutomationChoicesData extends JournalData
{
    /**
     * @param  list<string>  $actions
     * @param  list<ChatAutomationSpeakerData>  $speakers
     */
    public function __construct(
        public readonly array $actions,
        #[DataCollectionOf(ChatAutomationSpeakerData::class)]
        public readonly array $speakers,
    ) {}
}
