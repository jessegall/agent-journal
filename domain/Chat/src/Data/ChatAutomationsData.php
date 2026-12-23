<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Data\CreationOptionData;
use Domain\Automation\AutomationDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The automations of a chat, and what a new one is made with.
 */
#[TypeScript]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class ChatAutomationsData extends JournalData
{
    /**
     * @param  list<ChatAutomationData>  $items
     * @param  list<ChatAutomationActionData>  $actions
     * @param  list<ChatAutomationSpeakerData>  $speakers  whose words one can wait for
     * @param  bool  $canChange  whether the viewer may make, change and delete them
     * @param  string  $place  the chat, as a new one names it
     * @param  string  $createHref
     * @param  list<ChatAutomationEventData>  $events
     * @param  list<ChatAutomationPlaceData>  $destinations
     * @param  list<ChatAutomationPlaceData>  $sources
     * @param  list<CreationOptionData>  $checkTargets
     */
    public function __construct(
        #[DataCollectionOf(ChatAutomationData::class)]
        public readonly array $items,
        #[DataCollectionOf(ChatAutomationActionData::class)]
        public readonly array $actions,
        #[DataCollectionOf(ChatAutomationSpeakerData::class)]
        public readonly array $speakers,
        public readonly bool $canChange,
        public readonly string $place,
        public readonly string $createHref,
        #[DataCollectionOf(ChatAutomationPlaceData::class)]
        public readonly array $destinations,
        #[DataCollectionOf(ChatAutomationPlaceData::class)]
        public readonly array $sources,
        #[DataCollectionOf(ChatAutomationEventData::class)]
        public readonly array $events = [],
        #[DataCollectionOf(CreationOptionData::class)]
        public readonly array $checkTargets = [],
    ) {}
}
