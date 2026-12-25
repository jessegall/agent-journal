<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the user of an account decides on the card of refused repositories, and what they decided. Anyone else gets no names.
 */
#[TypeScript]
final class RepositoryDecisionData extends JournalData
{
    /**
     * @param  list<RequestedRepositoryLineData>  $repositories  none for anyone but the user of the account, and once
     *                                                           nothing waits any more
     * @param  Option<string>  $consequence  what allowing does; none for anyone but the user of the account
     * @param  list<PageActionData>  $answersForAll  none for a single repository
     * @param  list<DecidedRepositoryData>  $decided  those that wait no more
     */
    public function __construct(
        #[DataCollectionOf(RequestedRepositoryLineData::class)]
        public readonly array $repositories,
        public readonly Option $consequence,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $answersForAll,
        #[DataCollectionOf(DecidedRepositoryData::class)]
        public readonly array $decided,
    ) {}
}
