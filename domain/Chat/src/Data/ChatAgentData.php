<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The agent of a chat as its menu shows it: its name, its driver's mark, its driver and model, its page, and the
 * settings it can change, such as its model and effort.
 */
#[TypeScript]
final class ChatAgentData extends Data
{
    /**
     * @param  list<ChatAgentSettingData>  $settings
     */
    public function __construct(
        public readonly string $name,
        public readonly DriverMarkData $mark,
        public readonly string $line,
        public readonly string $href,
        #[DataCollectionOf(ChatAgentSettingData::class)]
        public readonly array $settings,
    ) {}
}
