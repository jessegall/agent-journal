<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What each agent that started before would get differently after publishing, with the action that publishes to them.
 */
#[TypeScript]
final class PublicationReviewData extends JournalData
{
    /**
     * @param  list<AgentChangesData>  $agents
     * @param  Option<PageActionData>  $publish  none when every agent has the newest files
     * @param  string  $upToDate
     */
    public function __construct(
        #[DataCollectionOf(AgentChangesData::class)]
        public readonly array $agents,
        public readonly Option $publish,
        public readonly string $upToDate,
    ) {}
}
