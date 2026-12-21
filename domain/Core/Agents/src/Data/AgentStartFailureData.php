<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why an agent could not start as its chat shows it, with what the user can do about it.
 */
#[TypeScript]
final class AgentStartFailureData extends JournalData
{
    /**
     * @param  string  $reason
     * @param  Option<string>  $output  what a build said last
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $reason,
        public readonly Option $output,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
