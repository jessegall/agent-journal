<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use App\Engine\Actors\Attributes\ActorKey;
use Domain\Scripts\Attributes\ScopeName;
use Domain\Scripts\Contracts\ScriptRecipient;
use Override;

/**
 * Agents and users: every type of actor a domain adds.
 */
#[ScopeName('Any')]
final readonly class AnyScope extends RecipientScope
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        $recipients = $this->registry->recipients();

        return array_map(static fn (ScriptRecipient $recipient): string => ActorKey::of($recipient)->key, $recipients);
    }
}
