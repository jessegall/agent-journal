<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Actors\ActorReference;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use Domain\Integrations\Dtos\VerifiedCredential;
use Domain\Integrations\Enums\CredentialSource;
use Domain\Integrations\Enums\IntegrationProvider;
use Domain\Integrations\Events\IntegrationAccountConnected;
use Domain\Integrations\Events\IntegrationAccountDisconnected;
use Domain\Integrations\Exceptions\IntegrationNotConnected;
use Domain\Integrations\Resources\IntegrationAccountResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An account of a service such as GitHub that an owner connected: its remote identity, where its credential came from,
 * and the reference of its sealed credential. Each owner holds at most one account of each service.
 *
 * @property string $id
 * @property IntegrationProvider $provider
 * @property string $remote_id
 * @property string $login
 * @property CredentialSource $source
 * @property int $authorization_epoch
 * @property string $credential_ref
 */
final class IntegrationAccount extends JournalModel
{
    use BelongsToOneActor;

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
    public static function connectGithub(ActorReference $owner, VerifiedCredential $credential): self
    {
        $account = new self();
        $account->provider = IntegrationProvider::Github;
        $account->authorization_epoch = 1;
        $account->belongTo($owner);
        $account->hold($credential);

        return $account;
    }

    /**
     * The owner's GitHub account, when one is connected.
     */
    public static function githubOf(ActorReference $owner): self|null
    {
        return self::query()->ownedBy($owner)->of(IntegrationProvider::Github)->first();
    }

    /**
     * The owner's connected GitHub account.
     *
     * @throws IntegrationNotConnected
     */
    public static function connectedGithubOf(ActorReference $owner): self
    {
        $account = self::githubOf($owner);
        self::assertConnected($account, IntegrationProvider::Github);

        return $account;
    }

    /**
     * @phpstan-assert self $account
     *
     * @throws IntegrationNotConnected
     */
    public static function assertConnected(self|null $account, IntegrationProvider $provider): void
    {
        if ($account === null) {
            throw IntegrationNotConnected::of($provider);
        }
    }

    // ----------[ Transitions ]----------

    /**
     * Holds a newly verified credential in place of the one before; another remote identity starts a new authorization.
     */
    public function hold(VerifiedCredential $credential): void
    {
        if ($this->exists && $this->remote_id !== $credential->remoteId) {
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

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function of(Builder $query, IntegrationProvider $provider): void
    {
        $query->where('provider', $provider->value);
    }

    // ----------[ Transformers ]----------

    public function asResource(): IntegrationAccountResource
    {
        return IntegrationAccountResource::from($this);
    }
}
