<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\ApplicationStatus;
use App\Connections\Integrations\IntegrationPolicy;
use App\Events\Connections\IntegrationApplicationRegistered;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;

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
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_applications')]
final class IntegrationApplication extends JournalModel implements ReadableModel
{
    use BoundedReads;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'configuration_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The owner's application for the policy's module and instance, claimed once before any provider is contacted.
     */
    public static function forInstance(
        ActorReference $owner,
        IntegrationPolicy $policy,
        string $callbackOrigin,
        string $approvedDigest,
    ): self {
        $parts = [$owner->type, $owner->id, $policy->module, $policy->base, $callbackOrigin];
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
        $application->status = ApplicationStatus::Pending;
        $application->setAttribute($application->getKeyName(), $application->newUniqueId());
        $application->insertIfAbsent();

        return self::query()->where('registration_key', $key)->sole();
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
     * The reference of the sealed client secret; an application not yet registered has none to give.
     */
    public function clientSecretRef(): string
    {
        return $this->secret_ref ?? throw IntegrationAttemptRefused::notRegistered();
    }

    /**
     * The providers at which the owner has a registered application.
     *
     * @return list<string>
     */
    public static function registeredProvidersOf(ActorReference $owner): array
    {
        return array_values(self::query()
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->whereNotNull('oauth_client_id')
            ->limit(100)
            ->pluck('provider')
            ->unique()
            ->all());
    }

    public static function findLockedOfOwner(string $id, ActorReference $owner): self
    {
        return self::query()
            ->whereKey($id)
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    // ----------[ Predicates ]----------

    public function isRegistered(): bool
    {
        return $this->status === ApplicationStatus::Registered;
    }
}
