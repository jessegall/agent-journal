<?php

declare(strict_types=1);

namespace Domain\Problems\Data;

use App\Agents\Enums\AgentPresence;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent the owner may hand a problem to: its label, its state in words and the session it runs now.
 *
 * @deprecated
 */
#[TypeScript]
final class ProblemRecipientData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $label,
        public readonly string $state,
        #[Ulid]
        public readonly string|null $expectedSessionId = null,
    ) {}

    /**
     * The agent as the picker offers it, with the session it runs now, if any.
     */
    public static function ofAgent(Agent $agent, AgentSession|null $session = null): self
    {
        $resource = $agent->asResource();
        $presence = AgentPresence::of($agent->isRetired(), $session !== null);

        return self::from([
            'id' => $resource->id,
            'label' => $resource->name,
            'state' => $presence->label(),
            'expectedSessionId' => $session?->asResource()->id,
        ]);
    }
}
