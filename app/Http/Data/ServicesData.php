<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Services section: the journal's own services as the updater reported them, the agent daemon's containers, and
 * the labels of the page.
 */
#[TypeScript]
final class ServicesData extends JournalData
{
    /**
     * @param  list<EngineServiceItemData>  $engine
     * @param  list<AgentContainerItemData>  $agents
     * @param  string|null  $reportedAt
     * @param  string|null  $staleNotice
     * @param  ServicesLabelsData  $labels
     */
    public function __construct(
        #[DataCollectionOf(EngineServiceItemData::class)]
        public readonly array $engine,
        #[DataCollectionOf(AgentContainerItemData::class)]
        public readonly array $agents,
        public readonly string|null $reportedAt,
        public readonly string|null $staleNotice,
        public readonly ServicesLabelsData $labels,
    ) {}
}
