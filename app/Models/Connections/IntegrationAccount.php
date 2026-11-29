<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Connections\Integrations\Enums\IntegrationAccountStatus;
use App\Events\Connections\IntegrationAccountChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;

/**
 * An owner's connected provider account, keyed by its application, tenant and immutable subject, never by its label.
 * Each new grant raises its generation, and a change names the generation it expects, so a stale change never
 * touches a newer grant. It keeps only a reference to its sealed credentials.
 *
 * @property string $id
 * @property string $owner_type
 * @property string $owner_id
 * @property string $application_id
 * @property string $external_authorization_id
 * @property string $subject_id
 * @property string $tenant_key
 * @property string $label
 * @property list<string> $grants
 * @property IntegrationAccountStatus $status
 * @property int $generation
 * @property string|null $secret_ref
 * @property CarbonImmutable|null $expires_at
 * @property string|null $refresh_claim
 * @property CarbonImmutable|null $claim_deadline
 * @property string|null $reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_accounts')]
final class IntegrationAccount extends JournalModel implements ReadableModel
{
    use BoundedReads;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grants' => 'array',
            'status' => IntegrationAccountStatus::class,
            'generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'claim_deadline' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Attaches a verified grant to the owner's account for its subject: a new account, or the next generation of the
     * one the owner has there.
     *
     * @param  list<string>  $grants
     */
    public static function attach(
        ActorReference $owner,
        IntegrationApplication $application,
        ExternalAuthorization $authorization,
        string $label,
        array $grants,
        string $secretRef,
    ): self {
        $account = self::query()
            ->where('owner_type', $owner->type)
            ->where('owner_id', $owner->id)
            ->where('application_id', $application->id)
            ->where('tenant_key', $authorization->tenant_key)
            ->where('subject_id', $authorization->subject_id)
            ->lockForUpdate()
            ->first();
        $account ??= new self();

        $account->owner_type = $owner->type;
        $account->owner_id = $owner->id;
        $account->application_id = $application->id;
        $account->external_authorization_id = $authorization->id;
        $account->subject_id = $authorization->subject_id;
        $account->tenant_key = $authorization->tenant_key;
        $account->label = $label;
        $account->grants = $grants;
        $account->secret_ref = $secretRef;
        $account->generation = $account->exists ? $account->generation + 1 : 1;
        $account->reason = null;
        $account->changeTo(IntegrationAccountStatus::Active);

        return $account;
    }

    // ----------[ Mutations ]----------

    /**
     * Stops every new use of the account at once, for the generation the owner saw; its remote cleanup follows.
     */
    public function disconnect(int $generation): void
    {
        if ($this->generation !== $generation) {
            throw IntegrationAttemptRefused::staleGeneration($generation, $this->generation);
        }

        if ($this->status === IntegrationAccountStatus::Active || $this->status === IntegrationAccountStatus::ReconnectRequired) {
            $this->changeTo(IntegrationAccountStatus::Disconnecting);
        }
    }

    // ----------[ Queries ]----------

    public static function findLockedById(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Internals ]----------

    /**
     * Saves the change and says so once the save commits.
     */
    private function changeTo(IntegrationAccountStatus $status): void
    {
        $this->status = $status;
        $this->saveAndAssert();
        $this->raise(new IntegrationAccountChanged($this->id, $this->owner_id, $status));
    }
}
