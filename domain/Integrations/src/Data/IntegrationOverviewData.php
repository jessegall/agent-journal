<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SavedKeyLinkData;
use App\Http\Data\ReaderChoiceData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An integration on its own page: where it goes, what it offers, how it came to be and what was called last.
 */
#[TypeScript]
final class IntegrationOverviewData extends JournalData
{
    /**
     * @param  string  $state
     * @param  Option<string>  $refusal  what the service refuses now
     * @param  Option<string>  $refusedAt
     * @param  string  $address
     * @param  string  $signIn
     * @param  Option<SavedKeyLinkData>  $signInKey  the saved key it points at, for its owner
     * @param  string  $usedIn
     * @param  list<ReaderChoiceData>  $reaches  where its owner can have it used; none when there is nothing to choose
     * @param  list<IntegrationActionLineData>  $actions
     * @param  list<IntegrationVersionLineData>  $versions  the newest first
     * @param  int  $versionCount
     * @param  list<IntegrationCallLineData>  $calls  the newest first; none for who may not see them
     * @param  int  $callCount
     * @param  string  $callsHref  every call
     */
    public function __construct(
        public readonly string $state,
        public readonly Option $refusal,
        public readonly Option $refusedAt,
        public readonly string $address,
        public readonly string $signIn,
        #[WithCastAndTransformer(OptionCast::class, SavedKeyLinkData::class)]
        public readonly Option $signInKey,
        public readonly string $usedIn,
        #[DataCollectionOf(ReaderChoiceData::class)]
        public readonly array $reaches,
        #[DataCollectionOf(IntegrationActionLineData::class)]
        public readonly array $actions,
        #[DataCollectionOf(IntegrationVersionLineData::class)]
        public readonly array $versions,
        public readonly int $versionCount,
        #[DataCollectionOf(IntegrationCallLineData::class)]
        public readonly array $calls,
        public readonly int $callCount,
        public readonly string $callsHref,
    ) {}
}
