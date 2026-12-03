<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Support\HomeAgent;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent the owner may hand a problem to: its label, its state in words and the session it runs now.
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
        public readonly string|null $expectedSessionId,
    ) {}

    public static function fromHomeAgent(HomeAgent $agent): self
    {
        return self::from([
            'id' => $agent->agentId,
            'label' => $agent->name,
            'state' => $agent->presence->label(),
            'expectedSessionId' => $agent->sessionId,
        ]);
    }
}
