<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new conversation with a new agent is started with: the inbox's label and the agent's values.
 */
final class StartConversationData extends CommandData
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
        public readonly CreateAgentData $agent,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $label, CreateAgentData $agent): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
