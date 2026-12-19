<?php

declare(strict_types=1);

namespace Domain\Scripts\Scopes;

use App\Engine\Actors\Contracts\Actor;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Contracts\ScriptScope;
use Domain\Scripts\Language\ScriptRegistry;
use Override;

/**
 * A scope of whole types of actor: an actor is in it when it is of one of the types it holds, whichever domain adds them.
 */
abstract readonly class RecipientScope implements ScriptScope
{
    public function __construct(protected ScriptRegistry $registry) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor, string $writerId): bool
    {
        return array_any($this->recipients(), $this->isOfType($actor, ?));
    }

    /**
     * Whether the actor is of the type of actor the key names; never for a type no domain adds.
     */
    private function isOfType(Actor $actor, string $key): bool
    {
        $recipient = $this->registry->recipientOf($key);

        return $recipient->map(static fn (ScriptRecipient $found): bool => $found->includes($actor))->getOrElse(false);
    }
}
