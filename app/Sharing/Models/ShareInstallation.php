<?php

declare(strict_types=1);

namespace App\Sharing\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sharing\Events\ShareInstallationHeld;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Resources\ShareInstallationResource;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property string $id
 * @property string $name
 * @property string|null $run_id
 * @property CarbonImmutable|null $run_lease_ends_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ShareInstallation extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    private const string NAME = 'installation';

    /**
     * How long a supervisor run holds the gateways after its last claim, outcome or health report.
     */
    private const int RUN_LEASE_SECONDS = 90;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'run_lease_ends_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The installation row, locked until the transaction ends. It is made by an insert that does nothing when it
     * exists, so two first writers never abort each other.
     */
    public static function create(): self
    {
        $installation = new self();

        $installation->setRawAttributes(['id' => $installation->newUniqueId(), 'name' => self::NAME]);

        $installation->insertIfAbsent();

        return self::query()->named(self::NAME)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Mutations ]----------

    /**
     * Holds the gateways for the supervisor run, a newer run taking them over and an older one refused, and answers
     * whether the run took them over just now.
     *
     * @throws GatewayRunStale
     */
    public function pauseFor(string $runId): bool
    {
        $this->assertRunNotStale($runId);

        $takesOver = $this->run_id !== $runId;
        $this->run_id = $runId;
        $this->run_lease_ends_at = CarbonImmutable::now()->addSeconds(self::RUN_LEASE_SECONDS);
        $this->saveAndAssert();
        $this->raise(new ShareInstallationHeld($this->id, $runId));

        return $takesOver;
    }

    // ----------[ Predicates ]----------

    public function isCurrentRun(string $runId): bool
    {
        return $this->run_id === $runId;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ShareInstallationResource
    {
        return ShareInstallationResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a run older than the one that holds the installation.
     *
     * @throws GatewayRunStale
     */
    private function assertRunNotStale(string $runId): void
    {
        if ($this->run_id !== null && strcmp($runId, $this->run_id) < 0) {
            throw GatewayRunStale::for($runId);
        }
    }

    // ----------[ Queries ]----------

    /**
     * Whether a sharing supervisor holds the gateways now: its lease was renewed within the last 90 seconds.
     */
    public static function hasLiveRun(): bool
    {
        return self::query()->named(self::NAME)->leasedNow()->exists();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * The installation while a run holds an unexpired lease on it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function leasedNow(Builder $query): void
    {
        $query->whereNotNull('run_id')->where('run_lease_ends_at', '>', CarbonImmutable::now());
    }
}
