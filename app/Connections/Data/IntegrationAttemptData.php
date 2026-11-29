<?php

declare(strict_types=1);

namespace App\Connections\Data;

use App\Connections\Integrations\Enums\AttemptPhase;
use App\Models\Connections\ConnectAttempt;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the owner's Connects still under way: its service, its phase, its deadline and its safe reason.
 */
#[TypeScript]
final class IntegrationAttemptData extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $provider,
        public readonly AttemptPhase $phase,
        public readonly string $deadline,
        public readonly string $reason,
    ) {}

    public static function fromAttempt(ConnectAttempt $attempt): self
    {
        return new self(
            $attempt->id,
            $attempt->provider,
            $attempt->phase,
            $attempt->expires_at->toIso8601String(),
            (string) $attempt->reason,
        );
    }
}
