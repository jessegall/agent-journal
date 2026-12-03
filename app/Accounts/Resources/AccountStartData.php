<?php

declare(strict_types=1);

namespace App\Accounts\Resources;

use App\Agents\Models\AgentSession;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recent start on an account in the account list, linking to the start's account page.
 */
#[TypeScript]
final class AccountStartData extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $sessionId,
        public readonly CarbonImmutable $startedAt,
        public readonly bool $isRunning,
    ) {}

    public static function fromAgentSession(AgentSession $session): self
    {
        return self::from([
            'sessionId' => $session->id,
            'startedAt' => $session->created_at,
            'isRunning' => $session->isActive(),
        ]);
    }
}
