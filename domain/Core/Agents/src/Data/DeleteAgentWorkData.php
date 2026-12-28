<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Domain\Core\Agents\Support\AgentWorkRemover;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The agents whose work is counted, or deleted once the caller confirms it.
 */
final class DeleteAgentWorkData extends CommandData
{
    /**
     * @param  list<string>  $agents
     * @param  bool  $isConfirmed
     */
    public function __construct(
        #[Min(1), Max(AgentWorkRemover::AGENTS_LIMIT)]
        public readonly array $agents,
        public readonly bool $isConfirmed = false,
    ) {}
}
