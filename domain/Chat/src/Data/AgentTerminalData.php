<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent's terminal: the commands it ran, oldest first.
 *
 * @deprecated
 */
#[TypeScript]
final class AgentTerminalData extends Data
{
    /**
     * @param  list<TerminalCommandData>  $commands
     */
    public function __construct(
        public readonly string $agentName,
        #[DataCollectionOf(TerminalCommandData::class)]
        public readonly array $commands,
    ) {}
}
