<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use Domain\Core\Actors\ActorsDomain;
use Domain\Scripts\Contracts\ScriptRecipient;
use Override;

/**
 * Agents and users: every type of actor a domain adds.
 */
final readonly class AnyScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'Any';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function domain(): string
    {
        return ActorsDomain::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        $recipients = $this->registry->recipients();

        return array_map(static fn (ScriptRecipient $recipient): string => $recipient::key(), $recipients);
    }
}
