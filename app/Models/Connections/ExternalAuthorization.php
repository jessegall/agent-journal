<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Connections\Exceptions\IntegrationAttemptRefused;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One remote grant family at a provider: its resolved issuer, the OAuth client and the account's immutable subject,
 * with the tenant only where the provider keeps grants apart by tenant. Exactly one owner of this journal may hold it.
 *
 * @property string $id
 * @property string $issuer
 * @property string $oauth_client_id
 * @property string $subject_id
 * @property string $tenant_key
 * @property string $owner_type
 * @property string $owner_id
 * @property CarbonImmutable|null $revocation_barrier_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('external_authorizations')]
final class ExternalAuthorization extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const string NO_TENANT = '';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'revocation_barrier_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Claims the grant family for the owner; the family another owner holds is refused and left as it is.
     */
    public static function create(
        ActorReference $owner,
        string $issuer,
        string $clientId,
        string $subject,
        string $tenant,
    ): self {
        $authorization = new self();
        $authorization->issuer = $issuer;
        $authorization->oauth_client_id = $clientId;
        $authorization->subject_id = $subject;
        $authorization->tenant_key = $tenant;
        $authorization->owner_type = $owner->type;
        $authorization->owner_id = $owner->id;
        $authorization->setAttribute($authorization->getKeyName(), $authorization->newUniqueId());
        $authorization->insertIfAbsent();

        $held = self::findFamily($issuer, $clientId, $subject, $tenant);
        $held->assertHeldBy($owner);

        return $held;
    }

    // ----------[ Asserts ]----------

    /**
     * @throws IntegrationAttemptRefused when another owner holds the family
     */
    private function assertHeldBy(ActorReference $owner): void
    {
        if ($this->owner_type !== $owner->type || $this->owner_id !== $owner->id) {
            throw IntegrationAttemptRefused::grantOwnedElsewhere();
        }
    }

    // ----------[ Queries ]----------

    /**
     * The grant family of the issuer, client, subject and tenant.
     */
    public static function findFamily(string $issuer, string $clientId, string $subject, string $tenant): self
    {
        return self::query()->ofFamily($issuer, $clientId, $subject, $tenant)->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofFamily(Builder $query, string $issuer, string $clientId, string $subject, string $tenant): void
    {
        $query->where('issuer', $issuer)
            ->where('oauth_client_id', $clientId)
            ->where('subject_id', $subject)
            ->where('tenant_key', $tenant);
    }
}
