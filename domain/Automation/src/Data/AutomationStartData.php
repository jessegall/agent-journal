<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a new automation can start from: the chats it can stand in and the examples.
 */
#[TypeScript]
final class AutomationStartData extends JournalData
{
    /**
     * @param  list<AutomationStartPlaceData>  $places  the one that was opened last first
     * @param  list<ExampleTabData>  $tabs
     * @param  list<AutomationExampleData>  $examples
     * @param  string  $createHref  starts a draft
     * @param  string  $askHref  gives a wish to the agent of a chat
     */
    public function __construct(
        #[DataCollectionOf(AutomationStartPlaceData::class)]
        public readonly array $places,
        #[DataCollectionOf(ExampleTabData::class)]
        public readonly array $tabs,
        #[DataCollectionOf(AutomationExampleData::class)]
        public readonly array $examples,
        public readonly string $createHref,
        public readonly string $askHref,
    ) {}
}
