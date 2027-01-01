<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What each agent that started before would get differently after publishing, with the action that publishes to them.
 */
#[TypeScript]
final class PublicationReviewData extends JournalData
{
    /**
     * @param  list<AgentChangesData>  $agents
     * @param  string  $upToDate
     * @param  Option<PageActionData>  $publish  none when every agent has the newest files
     * @param  OptionalProp  $openedFile  read only when the dialog asks for the lines of a file
     */
    public function __construct(
        #[DataCollectionOf(AgentChangesData::class)]
        public readonly array $agents,
        public readonly string $upToDate,
        public readonly Option $publish,
        #[LiteralTypeScriptType('OpenedFileChangeData')]
        public readonly OptionalProp $openedFile,
    ) {}

    /**
     * The review with the action that publishes to the agents.
     */
    public function withPublishAction(PageActionData $publish): self
    {
        return clone ($this, ['publish' => new Some($publish)]);
    }
}
