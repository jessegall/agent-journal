<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Models\Agent;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent at work on an account, with the address of its page.
 */
#[TypeScript]
final class AccountAgentData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
    ) {}

    /**
     * The agent by its name.
     */
    public static function fromAgent(Agent $agent): self
    {
        return new self($agent->name, $agent->address());
    }
}
