<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A choice for the agent of a new chat, as its menu offers it.
 */
#[TypeScript]
final class NewAgentChoiceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $emptyLabel  what stands there when nothing is chosen
     * @param  list<NewAgentOptionData>  $options
     * @param  Option<string>  $start  the option that is chosen at first
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $emptyLabel,
        #[DataCollectionOf(NewAgentOptionData::class)]
        public readonly array $options,
        public readonly Option $start = new None(),
    ) {}
}
