<?php

declare(strict_types=1);

namespace App\Sharing\Models;

use App\Mcp\Concerns\Linkable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sharing\Events\ShareInstallationHeld;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Resources\ShareInstallationResource;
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
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
final class ShareInstallation extends JournalModel implements RootModel
{
    use Linkable;

    public const string NAME = 'installation';

    /**
     * The id of the one installation row, by which it is read.
     */
    public const string INSTALLATION_ID = '00000000000000000000000001';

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
     * The installation row. The caller has asked, under its lock, that there is none yet; two first writers collide
     * on the unique name, and the bus runs the second again.
     */
    public static function create(): self
    {
        $installation = new self();
        $installation->setRawAttributes(['id' => self::INSTALLATION_ID, 'name' => self::NAME]);
        $installation->save();

        return $installation;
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

    // ----------[ Getters ]----------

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
        if ($this->hasNewerInstallationRun($runId)) {
            throw GatewayRunStale::for($runId);
        }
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

    /**
     * The journal's sharing installation while a run holds an unexpired lease on it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function liveRun(Builder $query): void
    {
        $query->named(self::NAME)->leasedNow();
    }

    /** @phpstan-assert-if-true !=null $this->run_id */
    private function hasNewerInstallationRun(string $runId): bool
    {
        return $this->run_id !== null && strcmp($runId, $this->run_id) < 0;
    }
}
