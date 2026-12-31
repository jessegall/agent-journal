<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agents that get ready for the first time in a chat, or could not start, as the chat shows them under its messages.
 */
#[TypeScript]
final class AgentStartsData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $description  what happens, for a user who waits
     * @param  list<AgentStartData>  $starts
     * @param  Option<string>  $readyTitle  the title once every step is done; none for several starts or a failed one
     * @param  Option<AgentPlaceData>  $place  who has the places they wait for; none while none of them waits for one
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $description,
        #[DataCollectionOf(AgentStartData::class)]
        public readonly array $starts,
        public readonly Option $readyTitle = new None(),
        #[WithCastAndTransformer(OptionCast::class, AgentPlaceData::class)]
        public readonly Option $place = new None(),
    ) {}
}
