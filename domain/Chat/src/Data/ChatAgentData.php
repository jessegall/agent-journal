<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent of a chat as its menu shows it: its name, its driver's mark, its driver and model, its page, and the
 * models and efforts it can run on, each a choice.
 */
#[TypeScript]
final class ChatAgentData extends Data
{
    /**
     * @param  list<ChatChoiceData>  $models
     * @param  list<ChatChoiceData>  $efforts
     */
    public function __construct(
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $href,
        #[DataCollectionOf(ChatChoiceData::class)]
        public readonly array $models,
        #[DataCollectionOf(ChatChoiceData::class)]
        public readonly array $efforts,
    ) {}
}
