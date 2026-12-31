<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The repositories of the setup's account, or why they were not listed.
 */
#[TypeScript]
final class RepositoryListingData extends JournalData
{
    /**
     * @param  list<AccountRepositoryData>  $repositories
     * @param  bool  $isPending
     * @param  Option<string>  $failure
     * @param  Option<string>  $note
     */
    public function __construct(
        #[DataCollectionOf(AccountRepositoryData::class)]
        public readonly array $repositories,
        public readonly bool $isPending,
        public readonly Option $failure,
        public readonly Option $note,
    ) {}
}
