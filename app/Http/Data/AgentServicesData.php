<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The containers of the agent daemon as the Services section shows them.
 */
#[TypeScript]
final class AgentServicesData extends JournalData
{
    /**
     * @param  list<AgentContainerItemData>  $items
     * @param  string  $noAgentsTitle
     * @param  string  $noAgentsText
     */
    public function __construct(
        #[DataCollectionOf(AgentContainerItemData::class)]
        public readonly array $items,
        public readonly string $noAgentsTitle,
        public readonly string $noAgentsText,
    ) {}
}
