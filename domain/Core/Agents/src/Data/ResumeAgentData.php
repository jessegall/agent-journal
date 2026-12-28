<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The agent that goes on, with the settings it has, and the inbox it goes on in.
 */
final class ResumeAgentData extends CommandData
{
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $inboxId,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $agentId, string $inboxId): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
