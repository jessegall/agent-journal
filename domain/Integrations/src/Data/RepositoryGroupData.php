<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use Domain\Chat\ChatDomain;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Repositories that belong together where a user picks some for a chat: those of projects, or of one owner.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class RepositoryGroupData extends JournalData
{
    /**
     * @param  string  $key
     * @param  Option<string>  $name  none for one without a heading
     * @param  string  $addHref  puts one of them on the list
     * @param  list<RepositoryOptionData>  $options
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $name,
        public readonly string $addHref,
        #[DataCollectionOf(RepositoryOptionData::class)]
        public readonly array $options,
    ) {}
}
