<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptScope;
use Override;

/**
 * Whoever wrote the script, an agent or a user, and nobody else.
 */
final readonly class MeScope implements ScriptScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Me';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
            'User',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor, string $writerId): bool
    {
        return $actor->getKey() === $writerId;
    }
}
