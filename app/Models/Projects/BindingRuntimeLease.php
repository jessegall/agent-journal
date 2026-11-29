<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Events\Connections\BindingRuntimeLeaseRevoked;
use App\Events\Connections\BindingRuntimeStopConfirmed;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * One runtime's lease on a linked folder, in one of its generations, under its agent's placement grant: each runtime
 * of the folder holds its own, renews and expires alone, and a revoked binding revokes every lease it holds.
 *
 * @property string $id
 * @property string $binding_id
 * @property string $runtime_id
 * @property int $runtime_generation
 * @property string $grant_id
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $stop_confirmed_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class BindingRuntimeLease extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;

    /**
     * The most leases one binding holds at once that a read lists.
     */
    public const int LISTED_MAXIMUM = 100;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'runtime_generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'stop_confirmed_at' => 'immutable_datetime',
            'revoked_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the device's receipt that the runtime stopped; a receipt taken already changes nothing.
     */
    /**
     * Ends the lease with the folder it was held on, which was revoked.
     */
    public function revoke(CarbonImmutable $revokedAt): void
    {
        $this->revoked_at = $revokedAt;
        $this->saveAndAssert();
        $this->raise(new BindingRuntimeLeaseRevoked($this->binding_id, $this->runtime_id));
    }

    public function confirmStop(CarbonImmutable $confirmedAt): void
    {
        if ($this->stop_confirmed_at !== null) {
            return;
        }

        $this->stop_confirmed_at = $confirmedAt;
        $this->saveAndAssert();
        $this->raise(new BindingRuntimeStopConfirmed($this->binding_id, $this->runtime_id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the lease is held: neither revoked nor stopped, and not past its expiry.
     */
    public function isHeldAt(CarbonImmutable $serverTime): bool
    {
        return $this->revoked_at === null && $this->stop_confirmed_at === null && $serverTime->lessThan($this->expires_at);
    }

    /**
     * Whether the lease ran out with no stop of its runtime confirmed.
     */
    public function isStopUnconfirmedAt(CarbonImmutable $serverTime): bool
    {
        return $this->stop_confirmed_at === null && ! $serverTime->lessThan($this->expires_at);
    }

    // ----------[ Queries ]----------

    /**
     * The runtime's lease in its generation, made on its first renewal and moved to the new expiry on each one after.
     */
    public static function renew(
        ProjectBinding $binding,
        string $runtimeId,
        int $runtimeGeneration,
        PlacementGrant $grant,
        CarbonImmutable $expiresAt,
    ): self {
        $lease = self::query()
            ->ofRuntime($runtimeId, $runtimeGeneration)
            ->lockForUpdate()
            ->first() ?? new self();

        $lease->binding_id = $binding->id;
        $lease->runtime_id = $runtimeId;
        $lease->runtime_generation = $runtimeGeneration;
        $lease->grant_id = $grant->id;
        $lease->expires_at = $expiresAt;
        $lease->saveAndAssert();

        return $lease;
    }

    /**
     * The runtime's leases on the binding that wait for its stop to be confirmed, newest first.
     *
     * @return list<self>
     */
    public static function findUnstoppedOn(string $bindingId, string $runtimeId): array
    {
        return array_values(self::query()
            ->where('binding_id', $bindingId)
            ->where('runtime_id', $runtimeId)
            ->whereNull('stop_confirmed_at')
            ->orderByDesc('runtime_generation')
            ->limit(self::LISTED_MAXIMUM)
            ->get()
            ->all());
    }

    /**
     * Revokes every lease the binding holds, as its revocation ends them; the runtimes' files stay.
     */
    /**
     * The leases on the folder not revoked yet, at most the listed number.
     *
     * @return list<self>
     */
    public static function findUnrevokedOn(string $bindingId): array
    {
        return array_values(
            self::query()->where('binding_id', $bindingId)->whereNull('revoked_at')->limit(self::LISTED_MAXIMUM)->get()->all(),
        );
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRuntime(Builder $query, string $runtimeId, int $runtimeGeneration): void
    {
        $query->where('runtime_id', $runtimeId)->where('runtime_generation', $runtimeGeneration);
    }
}
