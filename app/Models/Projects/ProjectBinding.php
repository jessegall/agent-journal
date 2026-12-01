<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Agents\Enums\ExecutionModeType;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersById;
use App\Connections\Enums\BindingReadiness;
use App\Events\Connections\ProjectBindingCreated;
use App\Events\Connections\ProjectBindingEnvironmentAssigned;
use App\Events\Connections\ProjectBindingLeaseEnded;
use App\Events\Connections\ProjectBindingReadinessChanged;
use App\Events\Connections\ProjectBindingRevoked;
use App\Exceptions\StartRefused;
use App\Models\Agents\Agent;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Models\Support\ProjectMembership;
use App\Projects\Contracts\ProjectOwned;
use App\Projects\Enums\ArrangementType;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\BindingRuntimeRefused;
use App\Projects\Exceptions\BindingUnrecoverable;
use App\Projects\Exceptions\PresenceRefused;
use App\Projects\Values\BindingFolder;
use App\Projects\Values\PresenceReceipt;
use App\Projects\Values\ProjectWorkspace;
use App\Projects\Values\ProviderEligibility;
use App\Projects\Values\StartPlace;
use App\Reads\Values\RelationRead;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Values\FrozenWorkspace;
use App\Support\TextSearch;
use App\Values\BindingDocker;
use App\Values\DriverFamily;
use App\Values\PresenceReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $host_id
 * @property string $project_id
 * @property string $main_agent_id
 * @property string $root_id
 * @property string $canonical_root
 * @property string|null $root_identity
 * @property string $project_label
 * @property string $machine_label
 * @property string $installation_secret
 * @property int $authority_generation
 * @property BindingReadiness $readiness
 * @property CarbonImmutable|null $last_contact_at
 * @property CarbonImmutable|null $presence_expires_at
 * @property string|null $boot_id
 * @property int $report_sequence
 * @property int $boot_generation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $environment_id
 * @property int $setup_generation
 * @property string|null $reconciled_boot_id
 * @property CarbonImmutable|null $revoked_at
 * @property string|null $docker_daemon_id
 * @property int $docker_generation
 * @property list<string> $docker_capabilities
 * @property-read StartPlace $start_place
 * @property-read Environment|null $environment
 * @property-read Host $host
 * @property-read Collection<int, BindingRuntimeLease> $leases
 * @property-read Agent $mainAgent
 * @property-read mixed $presence_receipt
 * @property-read Project $project
 * @property-read mixed $revoked_at_text
 *
 * @mixin \Eloquent
 */
final class ProjectBinding extends JournalModel implements ProjectOwned, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersById;
    use ProjectMembership;

    /**
     * How long one presence report keeps a binding ready; the relay reports again well before it ends.
     */
    public const int PRESENCE_SECONDS = 120;

    /**
     * The most connected folders one page of the list holds.
     */
    public const int PAGE_LIMIT = 25;

    /**
     * @column docker_capabilities list<string>
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'authority_generation' => 'integer',
            'readiness' => BindingReadiness::class,
            'last_contact_at' => 'immutable_datetime',
            'presence_expires_at' => 'immutable_datetime',
            'report_sequence' => 'integer',
            'boot_generation' => 'integer',
            'setup_generation' => 'integer',
            'revoked_at' => 'immutable_datetime',
            'docker_generation' => 'integer',
            'docker_capabilities' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Joins the folder to the project's environment through the host, pending until its relay first reports, in
     * authority generation 1.
     */
    public static function create(
        Host $host,
        Project $project,
        Environment $environment,
        Agent $mainAgent,
        BindingFolder $folder,
        string|null $id = null,
    ): self {
        $binding = new self();
        $binding->id = $id ?? self::resolveNewId();
        $binding->host_id = $host->id;
        $binding->project_id = $project->id;
        $mainAgent->assertSameProjectAs($binding);
        $binding->environment_id = $environment->id;
        $binding->main_agent_id = $mainAgent->id;
        $binding->root_id = $folder->rootId;
        $binding->canonical_root = $folder->canonicalRoot;
        $binding->root_identity = $folder->rootIdentity;
        $binding->project_label = $project->label;
        $binding->machine_label = $folder->machineLabel;
        $binding->installation_secret = $folder->installationSecret;
        $binding->authority_generation = 1;
        $binding->readiness = BindingReadiness::Pending;
        $binding->report_sequence = 0;
        $binding->boot_generation = 0;
        $binding->setup_generation = 0;
        $binding->docker_generation = 0;
        $binding->docker_capabilities = [];
        $binding->saveAndAssert();
        $binding->raise(new ProjectBindingCreated($binding->id, $project->id, $host->id, CarbonImmutable::now()));

        return $binding;
    }

    // ----------[ Mutations ]----------

    /**
     * Records a presence report by server time: a stale sequence changes nothing, and a new boot that takes over
     * replaces the live one and raises the boot generation.
     *
     * @throws PresenceRefused
     */
    public function recordPresence(PresenceReport $report): PresenceReceipt
    {
        $now = CarbonImmutable::now();
        $isSameBoot = $this->boot_id === $report->bootId;

        if ($isSameBoot && $report->sequence <= $this->report_sequence) {
            return $this->presence_receipt;
        }

        // A relay of a setup older than the one acknowledged changes nothing, as a stale sequence does.
        if ($report->setupGeneration < $this->setup_generation) {
            return $this->presence_receipt;
        }

        $this->assertNoOtherLiveBoot($isSameBoot, $now, $report);

        if (! $isSameBoot) {
            $this->boot_id = $report->bootId;
            $this->boot_generation++;
        }

        $readiness = $this->readinessOf($report);
        $changed = $readiness !== $this->readiness;

        if ($report->isReconciled) {
            $this->reconciled_boot_id = $report->bootId;
        }

        $this->report_sequence = $report->sequence;
        $this->setup_generation = $report->setupGeneration;
        $this->docker_daemon_id = $report->docker?->daemonId;
        $this->docker_generation = $report->docker === null ? 0 : $report->docker->bootGeneration;
        $this->docker_capabilities = $report->docker === null ? [] : $report->docker->capabilities;
        $this->readiness = $readiness;
        $this->last_contact_at = $now;
        $this->presence_expires_at = $now->addSeconds(self::PRESENCE_SECONDS);
        $this->saveAndAssert();

        if ($changed) {
            $this->raise(new ProjectBindingReadinessChanged($this->id, $readiness, $now));
        }

        return $this->presence_receipt;
    }

    /**
     * Takes the device's receipt that the runtime's session stopped, ending its leases; a receipt for a runtime that
     * holds none, or one taken already, changes nothing.
     */
    public function confirmStop(string $runtimeId): void
    {
        $leases = BindingRuntimeLease::findUnstoppedOn($this->id, $runtimeId);

        if ($leases === []) {
            return;
        }

        $now = CarbonImmutable::now();

        foreach ($leases as $lease) {
            $lease->confirmStop($now);
        }

        $this->raise(new ProjectBindingLeaseEnded($this->id, $runtimeId));
    }

    /**
     * Ends the binding's authority: the generation rises, so every credential issued under the one before is refused.
     */
    public function revoke(): void
    {
        if ($this->isRevoked()) {
            return;
        }

        $now = CarbonImmutable::now();
        $this->authority_generation++;
        $this->readiness = BindingReadiness::Revoked;
        $this->revoked_at = $now;
        $this->saveAndAssert();
        $this->raise(new ProjectBindingRevoked($this->id, $this->authority_generation, $now));
    }

    /**
     * Puts a binding with no environment into an environment of its own project, the owner's explicit choice.
     *
     * @throws BindingRuntimeRefused
     */
    public function assignEnvironment(Environment $environment): void
    {
        $this->assertOwnProjects($environment);

        $this->environment_id = $environment->id;
        $this->saveAndAssert();
        $this->raise(new ProjectBindingEnvironmentAssigned($this->id, $environment->id, CarbonImmutable::now()));
    }

    // ----------[ Predicates ]----------

    public function isRevoked(): bool
    {
        return $this->readiness === BindingReadiness::Revoked;
    }

    /**
     * Whether the relay of the binding's current boot reported what became of its earlier sessions, so starts and
     * commands may run again.
     */
    public function isReconciled(): bool
    {
        return $this->reconciled_boot_id !== null && $this->reconciled_boot_id === $this->boot_id;
    }

    /**
     * Whether a session's lease ended at this server time and its device has not confirmed the session stopped.
     */
    public function isStopUnconfirmedAt(CarbonImmutable $serverTime): bool
    {
        return $this->leases->contains(fn (BindingRuntimeLease $lease) => $lease->isStopUnconfirmedAt($serverTime));
    }

    /**
     * Whether the binding works in no environment yet: it starts nothing and runs no command until the owner assigns
     * one.
     */
    public function isEnvironmentUnassigned(): bool
    {
        return $this->environment_id === null;
    }

    /**
     * Whether a start names the binding's registered root: its root id and folder, in a folder its host permits.
     */
    public function isRootOf(string $rootId, string $folder): bool
    {
        return $rootId === $this->root_id
            && $folder === $this->canonical_root
            && $this->host->permitsFolder($folder);
    }

    /**
     * Whether this host may report the binding's presence: it is the binding's own host and the binding is not revoked.
     */
    public function isReportableBy(string $hostId): bool
    {
        return $this->host_id === $hostId && ! $this->isRevoked();
    }

    /**
     * Whether the binding's machine runs contained starts now: the binding is ready, and its relay's last report named
     * a Docker daemon whose probe passed. A folder whose owner kept its agents to the terminal runs none.
     */
    public function runsContainersAt(CarbonImmutable $serverTime): bool
    {
        return $this->readinessAt($serverTime) === BindingReadiness::Ready
            && $this->docker_daemon_id !== null
            && in_array(BindingDocker::CONTAINER_RUNTIME, $this->docker_capabilities, true);
    }

    /**
     * Whether the binding serves a start of the placement now: its host runs it, or a contained start runs on the
     * Docker its relay probed.
     */
    public function servesPlacementAt(ExecutionModeType $placement, CarbonImmutable $serverTime): bool
    {
        if ($placement === ExecutionModeType::RequiredContainer && $this->runsContainersAt($serverTime)) {
            return true;
        }

        return $this->host->runsPlacement($placement);
    }

    // ----------[ Transformers ]----------

    /**
     * Working in this folder, in the mode given, for an agent made to work here.
     *
     * @throws BindingRuntimeRefused when the binding works in no environment yet
     */
    public function workspace(WorkspaceMode $mode): ProjectWorkspace
    {
        $this->assertEnvironmentAssigned();

        return new ProjectWorkspace(
            $this->project_id,
            $this->environment_id,
            ProjectSourceType::Binding,
            $this->id,
            $mode,
        );
    }

    /**
     * Where the binding stands at this server time: a ready binding whose presence expired is offline.
     */
    public function readinessAt(CarbonImmutable $serverTime): BindingReadiness
    {
        if ($this->readiness !== BindingReadiness::Ready) {
            return $this->readiness;
        }

        if ($this->presence_expires_at === null || ! $serverTime->lessThan($this->presence_expires_at)) {
            return BindingReadiness::Offline;
        }

        return BindingReadiness::Ready;
    }

    /**
     * Whether the binding may start the driver: one whose hooks run isolated per session; the journal proves the build
     * on the relay's host itself before the start runs.
     */
    public function eligibilityOf(DriverFamily $family): ProviderEligibility
    {
        if (! $family->isolatesHooksPerSession) {
            return ProviderEligibility::unavailable(
                $family,
                "{$family->label} does not keep its hooks to one session yet, "
                    .'so a connected folder cannot run it isolated.',
            );
        }

        return ProviderEligibility::eligible($family);
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<StartPlace, never>
     */
    protected function startPlace(): Attribute
    {
        return Accessor::get(fn () => new StartPlace($this->host_id, $this->canonical_root));
    }

    /**
     * What the journal holds of the binding's presence now, with its effective readiness and last confirmed contact.
     *
     * @return Attribute<PresenceReceipt, never>
     */
    protected function presenceReceipt(): Attribute
    {
        return Accessor::get(function () {
            $now = CarbonImmutable::now();

            return new PresenceReceipt(
                $this->id,
                $this->boot_generation,
                $this->setup_generation,
                $now->toIso8601String(),
                (string) $this->presence_expires_at?->toIso8601String(),
                $this->authority_generation,
                $this->readinessAt($now)->value,
                $this->last_contact_at?->toIso8601String(),
            );
        });
    }

    /**
     * When the server took the binding's revocation, in ISO 8601; empty for a binding not revoked.
     *
     * @return Attribute<string, never>
     */
    protected function revokedAtText(): Attribute
    {
        return Accessor::get(fn () => (string) $this->revoked_at?->toIso8601String());
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Environment, $this>
     */
    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }

    /**
     * @return BelongsTo<Host, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(Host::class);
    }

    /**
     * Each runtime's lease on the folder, in each of its generations.
     *
     * @return HasMany<BindingRuntimeLease, $this>
     */
    public function leases(): HasMany
    {
        return $this->hasMany(BindingRuntimeLease::class, 'binding_id')->limit(BindingRuntimeLease::LISTED_MAXIMUM);
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function mainAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'main_agent_id');
    }

    // ----------[ Asserts ]----------

    /**
     * @throws StartRefused
     */
    private static function assertStartBindingExists(FrozenWorkspace $workspace): never
    {
        throw self::projectNotServed($workspace);
    }

    /**
     * @throws StartRefused
     */
    private function assertServesStart(
        FrozenWorkspace $workspace,
        ExecutionModeType $placement,
    ): void {
        $now = CarbonImmutable::now();

        if ($this->project_id !== $workspace->projectId || $this->readinessAt($now) !== BindingReadiness::Ready) {
            throw self::projectNotServed($workspace);
        }

        if (! $this->servesPlacementAt($placement, $now)) {
            throw StartRefused::containersNotServed(Project::findForId($workspace->projectId)->label);
        }
    }

    /**
     * @throws BindingRuntimeRefused when the binding works in no environment yet
     *
     * @phpstan-assert !null $this->environment_id
     */
    private function assertEnvironmentAssigned(): void
    {
        if ($this->environment_id === null) {
            throw BindingRuntimeRefused::environmentUnassigned($this->id);
        }
    }

    /**
     * Refuses a report from another boot while the live one has not been taken over.
     *
     * @throws PresenceRefused
     */
    private function assertNoOtherLiveBoot(bool $isSameBoot, CarbonImmutable $now, PresenceReport $report): void
    {
        if (! $isSameBoot && $this->hasLivePresenceAt($now) && ! $report->takesOver) {
            throw PresenceRefused::anotherBootIsLive($this->id);
        }
    }

    /**
     * Refuses an environment of another project.
     *
     * @throws BindingRuntimeRefused
     */
    private function assertOwnProjects(Environment $environment): void
    {
        if ($environment->project_id !== $this->project_id) {
            throw BindingRuntimeRefused::otherProjectsEnvironment($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function hasLivePresenceAt(CarbonImmutable $serverTime): bool
    {
        return $this->presence_expires_at !== null && $serverTime->lessThan($this->presence_expires_at);
    }

    /**
     * The readiness a report leaves: pending until the folder is set up, else ready.
     */
    private function readinessOf(PresenceReport $report): BindingReadiness
    {
        if (! $report->isProvisioned) {
            return BindingReadiness::Pending;
        }

        return BindingReadiness::Ready;
    }

    // ----------[ Queries ]----------

    /**
     * A new binding's id, allocated before the binding is made, so its main agent can name it as its workspace.
     */
    public static function resolveNewId(): string
    {
        return strtolower((string) Str::ulid());
    }

    /**
     * The exact linked folder frozen for a start, if its relay still serves that placement.
     *
     * @throws StartRefused
     */
    public static function findServingStart(FrozenWorkspace $workspace, ExecutionModeType $placement): self
    {
        $binding = self::query()->acrossProjects()->unrevoked()->withHost()->whereKey($workspace->sourceId)
            ->firstOr(fn () => self::assertStartBindingExists($workspace));

        $binding->assertServesStart($workspace, $placement);

        return $binding;
    }

    /**
     * One page of the unrevoked bindings of the projects shown, of the one project when one is named, whose project,
     * machine or environment label holds the search; by project label, machine and id, so a cursor reads the next
     * slice in the same order. The host and environment come with each.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findStartLocationsAfter(
        string $search,
        string|null $projectId,
        int $limit,
        string|null $cursor,
    ): CursorPaginator {
        return self::query()
            ->unrevoked()
            ->ofProjectWhenNamed($projectId)
            ->searchLabels($search)
            ->with(['host', 'environment'])
            ->inStartLocationOrder()
            ->cursorPaginate($limit, cursor: $cursor);
    }

    /**
     * The unrevoked binding of this id among the projects shown, with its host and environment, for a start that named
     * it; none when it is revoked or not shown.
     *
     * @return Option<self>
     */
    public static function findStartLocation(string $id): Option
    {
        $binding = self::query()->unrevoked()->with(['host', 'environment'])->find($id);

        return Option::fromValue($binding);
    }

    /**
     * The first binding on the host that is not revoked; none while it binds no project.
     */
    public static function findFirstServingOn(string $hostId): self|null
    {
        return self::query()->onHost($hostId)->unrevoked()->first();
    }

    public static function findServingInstall(string $id): self|null
    {
        return self::query()->acrossProjects()->unrevoked()->withHost()->find($id);
    }

    /**
     * The binding this host's redemption made under its installation secret.
     *
     * @throws BindingUnrecoverable
     */
    public static function findForHostByInstallationSecret(string $hostId, string $secret): self
    {
        return self::query()
            ->onHost($hostId)
            ->withInstallationSecret($secret)
            ->firstOr(BindingUnrecoverable::throwing()->generic());
    }

    /**
     * The binding of this host, whatever its readiness; another host's binding is refused.
     *
     * @throws PresenceRefused
     */
    public static function findForHost(string $hostId, string $id): self
    {
        return self::query()
            ->whereKey($id)
            ->onHost($hostId)
            ->firstOr(PresenceRefused::throwing()->notReadableBy($id));
    }

    /**
     * One page of the connected folders, PAGE_LIMIT at a time, oldest first by creation time and then id, with the
     * project, environment and host each names; the cursor reads the next slice in the same order.
     *
     * @return CursorPaginator<int, self>
     */
    public static function findPageAfter(string|null $cursor): CursorPaginator
    {
        return self::query()
            ->with([
                'project',
                'environment',
                'host',
                'leases' => RelationRead::complete(max: BindingRuntimeLease::LISTED_MAXIMUM)->constraint(),
            ])
            ->oldestFirst()
            ->cursorPaginate(self::PAGE_LIMIT, cursor: $cursor);
    }

    /**
     * The binding whose main agent this is, with its project, if the agent works in a connected folder: none or one.
     *
     * @return list<self>
     */
    public static function findForMainAgent(string $agentId): array
    {
        return array_values(
            self::query()->with('project')->withMainAgent($agentId)->unrevoked()->limit(1)->get()->all(),
        );
    }

    /**
     * The connected folder received from last, among these environments' or, with none named, among every project's:
     * the one a Project window shows.
     *
     * @param  list<string>  $environmentIds
     * @return Option<self>
     */
    public static function findLastContactIn(array $environmentIds): Option
    {
        return self::query()
            ->unrevoked()
            ->inEnvironmentsWhenNamed($environmentIds)
            ->lastContactFirst()
            ->firstOption();
    }

    /**
     * The binding's authority generation, which every lease renewal of its runtimes must carry.
     */
    public static function resolveAuthorityGenerationOf(string $bindingId): int
    {
        return self::query()->whereKey($bindingId)->firstOrFail()->authority_generation;
    }

    /**
     * Whether this agent is the main agent of a revoked binding, whose every call is refused.
     */
    public static function isMainAgentOfRevokedBinding(string $agentId): bool
    {
        return self::query()->withMainAgent($agentId)->revoked()->exists();
    }

    /**
     * The id of the live binding a local host serves, none or one: each binding has a host of its own. The host's call
     * belongs to no project, so the binding is found across them.
     *
     * @return list<string>
     */
    public static function resolveLiveIdOfLocalHost(string $hostId): array
    {
        return array_values(self::query()->acrossProjects()->onHost($hostId)->unrevoked()->onLocalHost()
            ->limit(1)->pluck('id')->all());
    }

    /**
     * The binding of this id, locked until the transaction ends.
     */
    public static function findLockedById(string $id): self
    {
        return self::query()->with('host')->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * The bindings of the one project when one is named, of every project otherwise.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProjectWhenNamed(Builder $query, string|null $projectId): void
    {
        $query->when($projectId !== null, fn (Builder $named) => $named->where('project_id', $projectId));
    }

    /**
     * By project label, machine and id, so a cursor reads the next slice in the same order.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStartLocationOrder(Builder $query): void
    {
        $query->orderBy('project_label')->orderBy('machine_label')->orderBy('id');
    }

    /**
     * The host's bindings.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onHost(Builder $query, string $hostId): void
    {
        $query->where('host_id', $hostId);
    }

    /**
     * The binding redeemed under the installation secret.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withInstallationSecret(Builder $query, string $secret): void
    {
        $query->where('installation_secret', $secret);
    }

    /**
     * The bindings whose main agent this is.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMainAgent(Builder $query, string $agentId): void
    {
        $query->where('main_agent_id', $agentId);
    }

    /**
     * The bindings not revoked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrevoked(Builder $query): void
    {
        $query->where('readiness', '!=', BindingReadiness::Revoked);
    }

    /**
     * The bindings whose project, machine or environment label holds the search; every binding for an empty one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function searchLabels(Builder $query, string $search): void
    {
        if (trim($search) === '') {
            return;
        }

        $pattern = '%'.TextSearch::literal($search).'%';

        $query->where(fn (Builder $labels) => $labels
            ->whereLike('project_label', $pattern, caseSensitive: false)
            ->orWhereLike('machine_label', $pattern, caseSensitive: false)
            ->orWhereHas(
                'environment',
                fn (Builder $environment) => $environment->whereLike('label', $pattern, caseSensitive: false),
            ));
    }

    /**
     * The revoked bindings.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function revoked(Builder $query): void
    {
        $query->where('readiness', BindingReadiness::Revoked);
    }

    /**
     * The bindings of the environments; every project's with none named.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function inEnvironmentsWhenNamed(Builder $query, array $ids): void
    {
        $query->when($ids !== [], fn (Builder $named) => $named->whereIn('environment_id', $ids));
    }

    /**
     * The bindings received from last first, those never received from at the end.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastContactFirst(Builder $query): void
    {
        $query->orderByRaw('last_contact_at desc nulls last');
    }

    /**
     * The bindings a local host serves.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onLocalHost(Builder $query): void
    {
        $query->whereHas('host', fn (Builder $host) => $host->where('arrangement', ArrangementType::Local));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withHost(Builder $query): void
    {
        $query->with('host');
    }

    /**
     * The refusal of a start whose project no binding serves, naming the project it asked for.
     */
    private static function projectNotServed(FrozenWorkspace $workspace): StartRefused
    {
        return StartRefused::projectNotServed(Project::findForId($workspace->projectId)->label);
    }
}
