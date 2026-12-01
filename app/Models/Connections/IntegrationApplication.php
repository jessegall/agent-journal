<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\ApplicationStatus;
use App\Connections\Integrations\Enums\CredentialSource;
use App\Connections\Integrations\IntegrationPolicy;
use App\Events\Connections\IntegrationApplicationApproved;
use App\Events\Connections\IntegrationApplicationRegistered;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The journal's application at one provider instance, registered once per owner, module, instance and callback
 * origin and reused by every later connection there. It keeps the approved policy it was registered under and only a
 * reference to its client secret.
 *
 * @property string $id
 * @property string $registration_key
 * @property string|null $owner_type
 * @property string|null $owner_id
 * @property string $provider
 * @property string $canonical_base
 * @property string $issuer
 * @property string $callback_origin
 * @property string|null $external_app_id
 * @property string|null $oauth_client_id
 * @property string $approved_policy_digest
 * @property string|null $slug
 * @property string|null $secret_ref
 * @property int $configuration_version
 * @property ApplicationStatus $status
 * @property CredentialSource $credential_source
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_applications')]
final class IntegrationApplication extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credential_source' => CredentialSource::class,
            'status' => ApplicationStatus::class,
            'configuration_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's application for the policy's module and instance, claimed once before any provider is contacted.
     */
    public static function create(
        ActorReference $owner,
        IntegrationPolicy $policy,
        string $callbackOrigin,
        string $approvedDigest,
        CredentialSource $source = CredentialSource::OAuth,
    ): self {
        $parts = [
            $owner->type,
            $owner->id,
            $policy->module,
            $policy->base,
            $callbackOrigin,
        ];

        $key = hash('sha256', implode("\n", $parts));
        $application = new self();
        $application->registration_key = $key;
        $application->owner_type = $owner->type;
        $application->owner_id = $owner->id;
        $application->provider = $policy->module;
        $application->canonical_base = $policy->base;
        $application->issuer = $policy->issuer;
        $application->callback_origin = $callbackOrigin;
        $application->approved_policy_digest = $approvedDigest;
        $application->credential_source = $source;

        // An application of the GitHub CLI has nothing to register: the machine's gh holds its credential.
        $application->status = $source === CredentialSource::GithubCli
            ? ApplicationStatus::Registered
            : ApplicationStatus::Pending;

        $application->setAttribute($application->getKeyName(), $application->newUniqueId());
        $application->insertIfAbsent();

        return self::findOfRegistrationKey($key);
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps what the provider registered (its public ids and a reference to the sealed client secret, never the
     * secret) and the policy approved for this client, which every later use of its credentials must still match.
     */
    public function recordRegistration(
        string $externalAppId,
        string $clientId,
        string $slug,
        string $secretRef,
        string $approvedDigest,
    ): void {
        $this->external_app_id = $externalAppId;
        $this->oauth_client_id = $clientId;
        $this->slug = $slug;
        $this->secret_ref = $secretRef;
        $this->approved_policy_digest = $approvedDigest;
        $this->configuration_version++;
        $this->status = ApplicationStatus::Registered;
        $this->saveAndAssert();
        $this->raise(new IntegrationApplicationRegistered($this->id));
    }

    /**
     * Records the policy the owner approved on connecting again, when the module changed since; the same approval
     * changes nothing.
     */
    public function recordApproval(string $approvedDigest): void
    {
        if ($this->approved_policy_digest === $approvedDigest) {
            return;
        }

        $this->approved_policy_digest = $approvedDigest;
        $this->saveAndAssert();
        $this->raise(new IntegrationApplicationApproved($this->id));
    }

    /**
     * Whether the application's accounts hold a token of the GitHub CLI on the owner's machine, which is never revoked.
     */
    public function isFromGithubCli(): bool
    {
        return $this->credential_source === CredentialSource::GithubCli;
    }

    /**
     * The reference of the sealed client secret; an application not yet registered has none to give.
     */
    public function clientSecretRef(): string
    {
        $this->assertRegistered();

        return (string) $this->secret_ref;
    }

    /**
     * The owner's own application, locked for a change; another owner's is not found.
     */
    public static function findLockedOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()->whereKey($id)->ofOwner($owner)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Predicates ]----------

    public function isRegistered(): bool
    {
        return $this->status === ApplicationStatus::Registered;
    }

    // ----------[ Asserts ]----------

    /**
     * @throws IntegrationAttemptRefused when the application is not registered yet
     */
    private function assertRegistered(): void
    {
        if ($this->secret_ref === null) {
            throw IntegrationAttemptRefused::notRegistered();
        }
    }

    // ----------[ Queries ]----------

    public static function findOfRegistrationKey(string $key): self
    {
        return self::query()->ofRegistrationKey($key)->firstOrFail();
    }

    /**
     * The providers at which the owner has a registered application.
     *
     * @return list<string>
     */
    public static function resolveRegisteredProvidersOf(ActorReference $owner): array
    {
        return array_values(self::query()
            ->ofOwner($owner)
            ->registered()
            ->limit(100)
            ->pluck('provider')
            ->unique()
            ->all());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOwner(Builder $query, ActorReference $owner): void
    {
        $query->where('owner_type', $owner->type)->where('owner_id', $owner->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function registered(Builder $query): void
    {
        $query->whereNotNull('oauth_client_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRegistrationKey(Builder $query, string $key): void
    {
        $query->where('registration_key', $key);
    }
}
