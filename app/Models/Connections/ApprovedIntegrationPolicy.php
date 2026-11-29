<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Connections\Integrations\IntegrationPolicy;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * An integration policy as it was approved, kept by its digest for as long as anything approved under it lives: a use
 * compares the module's current policy with it, and a cleanup reads its original recipients from it.
 *
 * @property string $id
 * @property string $policy_digest
 * @property string $module_key
 * @property array<string, mixed> $snapshot
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_policy_approvals')]
final class ApprovedIntegrationPolicy extends JournalModel implements ReadableModel
{
    use BoundedReads;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the policy's approval once; approving the same policy again changes nothing.
     */
    public static function approve(IntegrationPolicy $policy): self
    {
        $approval = new self();
        $approval->policy_digest = $policy->digest();
        $approval->module_key = $policy->module;
        $approval->snapshot = $policy->snapshot();
        $approval->setAttribute($approval->getKeyName(), $approval->newUniqueId());
        $approval->insertIfAbsent();

        return self::findOfDigest($policy->digest());
    }

    // ----------[ Queries ]----------

    public static function findOfDigest(string $digest): self
    {
        return self::query()->ofDigest($digest)->sole();
    }

    public static function isApproved(string $digest): bool
    {
        return self::query()->ofDigest($digest)->exists();
    }

    public function policy(): IntegrationPolicy
    {
        return IntegrationPolicy::fromSnapshot($this->snapshot);
    }

    // ----------[ Scopes ]----------

    /**
     * The approval of the policy with this digest.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofDigest(Builder $query, string $digest): void
    {
        $query->where('policy_digest', $digest);
    }
}
