<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A service as its owner reviewed it in the dialog, ready to save: for a new account, or for the version of the account
 * it replaces.
 */
final class DescribedServiceData extends CommandData
{
    /**
     * @param  string  $accountId
     * @param  string  $name
     * @param  IntegrationDefinitionData  $definition
     * @param  Option<SavedSignInData>  $signIn  none for a public service, and for one that keeps the sign-in it has
     * @param  int  $version  the version of the account it replaces
     * @param  Option<string>  $inboxId  the one chat a new account is used in; none for every chat of its owner
     * @param  Option<string>  $proposerActorId  the agent that proposed it; none for what its owner made
     * @param  Option<int>  $restoredNumber  the version it brings back
     */
    public function __construct(
        #[Ulid]
        public readonly string $accountId,
        #[Filled, Max(80)]
        public readonly string $name,
        public readonly IntegrationDefinitionData $definition,
        #[SensitiveParameter]
        public readonly Option $signIn,
        public readonly int $version = 1,
        public readonly Option $inboxId = new None(),
        public readonly Option $proposerActorId = new None(),
        public readonly Option $restoredNumber = new None(),
    ) {}

    /**
     * The same service as one the agent proposed.
     */
    public function proposedBy(string $actorId): self
    {
        return clone ($this, ['proposerActorId' => new Some($actorId)]);
    }

    /**
     * Whether a request to the service needs a sign-in.
     */
    public function signsIn(): bool
    {
        return $this->definition->signIn !== [];
    }

    /**
     * Whether the sign-in made for the definition still holds for the service as described now.
     */
    public function takesSignInOf(IntegrationDefinitionData $previous): bool
    {
        return $this->definition->takesSignInOf($previous);
    }

    /**
     * The definition of the service as it replaces the one before, in the version.
     */
    public function definitionReplacing(IntegrationDefinitionData $previous, int $version): IntegrationDefinitionData
    {
        return $this->definition->replacing($previous, $version);
    }
}
