<?php

declare(strict_types=1);

namespace App\Models\Connections;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Connections\CallbackLeaseChanged;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * One Connect attempt's demand for the callback gateway: it holds the gateway open until the attempt ends or its ten
 * minutes pass, whichever comes first. The gateway closes once no live lease of its configuration is left.
 *
 * @property string $id
 * @property string $attempt_id
 * @property string $share_gateway_configuration_id
 * @property int|null $endpoint_version
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable|null $released_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('integration_callback_leases')]
final class CallbackLease extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const int MINUTES = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'endpoint_version' => 'integer',
            'expires_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the attempt's demand once; reserving it again answers the lease it already has.
     */
    public static function create(string $attemptId, string $configurationId, CarbonImmutable $now): self
    {
        $lease = new self();
        $lease->attempt_id = $attemptId;
        $lease->share_gateway_configuration_id = $configurationId;
        $lease->expires_at = $now->addMinutes(self::MINUTES);
        $lease->setAttribute($lease->getKeyName(), $lease->newUniqueId());
        $lease->insertIfAbsent();

        return self::findOfAttempt($attemptId);
    }

    // ----------[ Mutations ]----------

    /**
     * Pins the lease to the endpoint version that serves it, so a newer endpoint never inherits it.
     */
    public function pinTo(int $endpointVersion): void
    {
        $this->endpoint_version = $endpointVersion;
        $this->saveAndAssert();
        $this->raise(new CallbackLeaseChanged($this->id, false));
    }

    /**
     * Ends the demand at once; releasing it again changes nothing.
     */
    public function release(CarbonImmutable $now): void
    {
        if ($this->released_at !== null) {
            return;
        }

        $this->released_at = $now;
        $this->saveAndAssert();
        $this->raise(new CallbackLeaseChanged($this->id, true));
    }

    // ----------[ Queries ]----------

    public static function findOfAttempt(string $attemptId): self
    {
        return self::query()->ofAttempt($attemptId)->firstOrFail();
    }

    /**
     * The attempt's lease, if it holds one: an attempt through a public callback origin holds none.
     *
     * @return Option<self>
     */
    public static function findHeldBy(string $attemptId): Option
    {
        $lease = self::query()->ofAttempt($attemptId)->first();

        return Option::fromValue($lease);
    }

    public function isLive(CarbonImmutable $now): bool
    {
        return $this->released_at === null && $this->expires_at->isAfter($now);
    }

    /**
     * Whether any attempt still holds the configuration's gateway open.
     */
    public static function hasLiveOf(string $configurationId, CarbonImmutable $now): bool
    {
        return self::query()->ofConfiguration($configurationId)->liveAt($now)->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAttempt(Builder $query, string $attemptId): void
    {
        $query->where('attempt_id', $attemptId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofConfiguration(Builder $query, string $configurationId): void
    {
        $query->where('share_gateway_configuration_id', $configurationId);
    }

    /**
     * The leases neither released nor past their deadline.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function liveAt(Builder $query, CarbonImmutable $now): void
    {
        $query->whereNull('released_at')->where('expires_at', '>', $now);
    }
}
