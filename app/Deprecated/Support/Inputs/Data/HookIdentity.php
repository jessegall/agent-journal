<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Inputs\Data;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * @deprecated
 */
final class HookIdentity extends Data
{
    /**
     * @param  int|null  $contextPercent  How full the agent's context is, in whole percent, when its driver measured it
     *                                    with the hook.
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        #[Ulid]
        public readonly string $sessionId,
        #[ExternalId('the driver')]
        public readonly string $hookId,
        public readonly string $inputDigest,
        public readonly int|null $contextPercent = null,
    ) {}

    /**
     * The same hook, with how full the agent's context is.
     */
    public function measured(int $contextPercent): self
    {
        return clone ($this, ['contextPercent' => $contextPercent]);
    }
}
