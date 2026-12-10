<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Deprecated\Actors\ActorReference;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Data;

/**
 * A sealed credential as the app holds it: the opaque reference the credential service gave and the owner it is bound
 * to, never the credential itself.
 *
 * @deprecated
 */
final class HeldCredentialData extends Data
{
    public function __construct(
        public readonly string $reference,
        public readonly string $owner,
    ) {}

    public static function ofAccount(IntegrationAccount $account): self
    {
        return new self($account->credential_ref, $account->owningActor()->text());
    }

    public function ownerReference(): ActorReference
    {
        return ActorReference::fromText($this->owner);
    }
}
