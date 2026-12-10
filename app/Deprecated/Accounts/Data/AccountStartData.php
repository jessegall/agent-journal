<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Data;

use App\Agents\Models\AgentSession;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One recent start on an account in the account list, linking to the start's account page.
 *
 * @deprecated
 */
#[TypeScript]
final class AccountStartData extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $sessionId,
        public readonly CarbonImmutable $startedAt,
        public readonly bool $isRunning,
    ) {}

    public static function fromAgentSession(AgentSession $session): self
    {
        $sessionResource = $session->asResource();

        return self::from([
            'sessionId' => $sessionResource->id,
            'startedAt' => $sessionResource->createdAt,
            'isRunning' => $session->isActive(),
        ]);
    }
}
