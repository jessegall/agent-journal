<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\CreationOptionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the form of an automation lets someone choose from in its chat.
 */
#[TypeScript]
final class ChatAutomationChoicesData extends JournalData
{
    /**
     * @param  list<ChatAutomationActionData>  $actions
     * @param  list<ChatAutomationSpeakerData>  $speakers  whose words one can wait for
     * @param  list<ChatAutomationEventData>  $events
     * @param  list<ChatAutomationPlaceData>  $destinations
     * @param  list<ChatAutomationPlaceData>  $sources
     * @param  list<CreationOptionData>  $checkTargets
     * @param  list<AutomationIntegrationData>  $integrations
     * @param  AutomationLimitsData  $limits
     * @param  string  $connectHref  where to connect another integration; empty while there is no way
     */
    public function __construct(
        #[DataCollectionOf(ChatAutomationActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(ChatAutomationSpeakerData::class)]
        public readonly array $speakers,
        #[DataCollectionOf(ChatAutomationEventData::class)]
        public readonly array $events,
        #[DataCollectionOf(ChatAutomationPlaceData::class)]
        public readonly array $destinations,
        #[DataCollectionOf(ChatAutomationPlaceData::class)]
        public readonly array $sources,
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $checkTargets,
        #[DataCollectionOf(AutomationIntegrationData::class)]
        public readonly array $integrations,
        public readonly AutomationLimitsData $limits,
        public readonly string $connectHref,
    ) {}
}
