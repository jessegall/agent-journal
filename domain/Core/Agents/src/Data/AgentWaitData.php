<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Enums\WaitNext;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A wait of an agent: what for, what happens next and both in a few words. No agent waits without them.
 */
#[TypeScript]
final class AgentWaitData extends JournalData
{
    public function __construct(
        public readonly AgentWaitReason $reason,
        public readonly WaitNext $next,
        public readonly string $line,
    ) {}

    /**
     * The wait for this reason.
     *
     * @param  AgentWaitReason  $reason
     * @param  Option<string>  $name  who or what keeps the agent waiting; none for a reason that names nobody
     * @return self
     */
    public static function for(AgentWaitReason $reason, Option $name = new None()): self
    {
        $words = $name->map(static fn (string $value): array => ['name' => $value])->getOrElse([]);

        return new self($reason, $reason->next(), __("agents.waits.{$reason->value}", $words));
    }
}
