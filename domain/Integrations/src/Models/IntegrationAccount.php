<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\BelongsToOneActor;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Events\IntegrationAccountConnected;
use Domain\Integrations\Events\IntegrationAccountDisconnected;
use Domain\Integrations\Policies\IntegrationPolicy;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;

/**
 * An account of a service such as GitHub that an owner connected: its remote identity, where its credential came from,
 * and the reference of its sealed credential. Each owner holds at most one account of each service.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property IntegrationProvider $provider
 * @property string $remote_id
 * @property string $login
 * @property CredentialSource $source
 * @property int $authorization_epoch
 * @property string $credential_ref
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(IntegrationPolicy::class)]
final class IntegrationAccount extends JournalModel implements RootModel
{
    use BelongsToOneActor;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => IntegrationProvider::class,
            'source' => CredentialSource::class,
            'authorization_epoch' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's newly connected GitHub account, holding the verified credential.
     */
    public static function create(ActorReference $owner, VerifiedCredential $credential): self
    {
        $account = new self();
        $account->provider = IntegrationProvider::Github;
        $account->authorization_epoch = 1;
        $account->belongTo($owner);
        $account->hold($credential);

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Holds a newly verified credential in place of the one before; another remote identity starts a new authorization.
     */
    public function hold(VerifiedCredential $credential): void
    {
        if ($this->hasDifferentRemoteAccount($credential)) {
            $this->authorization_epoch++;
        }

        $this->remote_id = $credential->remoteId;
        $this->login = $credential->login;
        $this->source = $credential->source;
        $this->credential_ref = $credential->reference;
        $this->saveAndAssert();
        $this->raise(new IntegrationAccountConnected($this->id));
    }

    /**
     * Stops every read with the account; the caller erases its sealed credential.
     */
    public function disconnect(): void
    {
        $this->deleteAndAssert();
        $this->raise(new IntegrationAccountDisconnected($this->id));
    }

    // ----------[ Getters ]----------

    public function asResource(): IntegrationAccountResource
    {
        return IntegrationAccountResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function of(Builder $query, IntegrationProvider $provider): void
    {
        $query->where('provider', $provider->value);
    }

    private function hasDifferentRemoteAccount(VerifiedCredential $credential): bool
    {
        return $this->exists && $this->remote_id !== $credential->remoteId;
    }
}
