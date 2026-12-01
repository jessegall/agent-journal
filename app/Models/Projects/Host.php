<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Drivers\Enums\ExecutablePlace;
use App\Agents\Enums\ExecutionModeType;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Connections\HostAllowedImagesForgotten;
use App\Events\Connections\HostCallAnswered;
use App\Events\Connections\HostCallFailed;
use App\Events\Connections\HostCapabilitiesRecorded;
use App\Events\Connections\HostHeartbeatRecorded;
use App\Events\Connections\HostImagesAllowed;
use App\Events\Connections\HostProtocolRecorded;
use App\Events\Connections\HostReenrolled;
use App\Events\Connections\HostReleaseRecorded;
use App\Events\Connections\HostRevoked;
use App\Events\Connections\HostUpgradeAwaited;
use App\Events\Connections\HostUpgradeFailed;
use App\Events\Connections\HostUpgradeInstructed;
use App\Exceptions\HostCredentialRefused;
use App\Exceptions\HostUnavailable;
use App\Exceptions\StartRefused;
use App\Files\Values\RelativeWorkspacePath;
use App\Hosts\Data\FailedHostCallData;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\InstructionSignature;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProtocol;
use App\Hosts\Values\HostLinkFailure;
use App\Models\Agents\Agent;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Models\Support\JournalModel;
use App\Projects\Enums\ArrangementType;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Exceptions\HostArrangementRefused;
use App\Projects\Values\StartPlace;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Values\FrozenWorkspace;
use App\Terminals\Enums\TerminalInputType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $installation_name
 * @property string $credential_hash
 * @property list<string> $start_roots
 * @property ArrangementType $arrangement
 * @property int $protocol
 * @property string|null $instruction_secret
 * @property list<string> $capabilities
 * @property list<string> $allowed_images
 * @property string|null $release
 * @property string|null $upgrade_release
 * @property string|null $upgrade_instruction_id
 * @property string|null $upgrade_failure
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $last_answered_at
 * @property CarbonImmutable|null $failing_since
 * @property HostLinkFailure|null $link_failure
 * @property CarbonImmutable|null $last_heartbeat_at
 * @property string|null $last_failure
 * @property DataCollection<int, FailedHostCallData>|null $reported_failures
 * @property string|null $failing_route
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class Host extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * What the instruction secret is worked out for, on both sides.
     */
    public const string INSTRUCTION_SECRET_CONTEXT = 'journal host protocol 1 instructions';

    /**
     * The capability a host's inventory names when its daemon mounts one folder of a volume (Docker API 1.45 or newer).
     */
    public const string VOLUME_FOLDER_CAPABILITY = 'volume-subpath';

    /**
     * The capability a host's inventory names once a real Git stage, commit and resume proved its scoped Git view for
     * a writer; until then no writable worktree starts there.
     */
    public const string WRITABLE_WORKTREE_CAPABILITY = 'worktree-write';

    /**
     * @return array<string, string>
     *
     * @column start_roots list<string>
     * @column capabilities list<string>
     * @column allowed_images list<string>
     */
    protected function casts(): array
    {
        return [
            'arrangement' => ArrangementType::class,
            'protocol' => 'integer',
            'instruction_secret' => 'encrypted',
            'capabilities' => 'array',
            'allowed_images' => 'array',
            'start_roots' => 'array',
            'revoked_at' => 'immutable_datetime',
            'last_answered_at' => 'immutable_datetime',
            'failing_since' => 'immutable_datetime',
            'link_failure' => HostLinkFailure::class,
            'last_heartbeat_at' => 'immutable_datetime',
            'reported_failures' => DataCollection::class.':'.FailedHostCallData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A host enrolled under its installation name, holding only the hash of its secret, its start roots and the
     * arrangement it runs agents in.
     *
     * @param  list<string>  $startRoots
     */
    public static function create(
        string $installationName,
        string $secret,
        array $startRoots,
        ArrangementType $arrangement,
        int $protocol = HostProtocol::ENROLLED,
    ): self {
        $host = new self();
        $host->installation_name = $installationName;
        $host->credential_hash = self::digestOf($secret);
        $host->start_roots = $startRoots;
        $host->arrangement = $arrangement;
        $host->protocol = $protocol;
        $host->instruction_secret = self::resolveInstructionSecretOf($secret);
        $host->saveAndAssert();

        return $host;
    }

    // ----------[ Mutations ]----------

    /**
     * Renews credentials and roots and clears the previous inventory and failure state.
     * The host keeps its existing processes and instructions.
     *
     * @param  list<string>  $startRoots
     */
    public function reenroll(string $secret, array $startRoots): void
    {
        $this->credential_hash = self::digestOf($secret);
        $this->instruction_secret = self::resolveInstructionSecretOf($secret);
        $this->start_roots = $startRoots;
        $this->failing_since = null;
        $this->failing_route = null;
        $this->last_failure = null;
        $this->reported_failures = null;
        $this->last_heartbeat_at = null;
        $this->last_answered_at = null;
        $this->allowed_images = [];
        $this->upgrade_release = null;
        $this->upgrade_instruction_id = null;
        $this->upgrade_failure = null;
        $this->saveAndAssert();
        $this->raise(new HostReenrolled($this->id));
    }

    /**
     * Keeps the moment the host's heartbeat last reached the journal.
     */
    public function recordHeartbeat(CarbonImmutable $at): void
    {
        $this->last_heartbeat_at = $at;
        $this->saveAndAssert();
        $this->raise(new HostHeartbeatRecorded($this->id));
    }

    /**
     * Keeps a server error the journal answered one of the host's calls with: since when its calls fail, on which
     * route, and why the latest did; a genuine failure is also kept as the host's link evidence.
     */
    public function recordCallFailure(string $route, int $status, string $reason, CarbonImmutable $at): void
    {
        $this->failing_since ??= $at;
        $this->failing_route ??= $route;
        $this->last_failure = "{$route} answered {$status}: {$reason}";
        $this->noteLinkFailure($route, $status, $at);
        $this->saveAndAssert();
        $this->raise(new HostCallFailed($this->id));
    }

    /**
     * The host's heartbeat stayed away: it fails for host control from the moment given, while its link evidence is
     * left as it is, so a sleeping host is no link failure.
     */
    public function markHeartbeatSilent(string $route, CarbonImmutable $at): void
    {
        $this->failing_since ??= $at;
        $this->failing_route ??= $route;
        $this->last_failure = "{$route}: no heartbeat";
        $this->saveAndAssert();
        $this->raise(new HostCallFailed($this->id));
    }

    /**
     * Keeps that the journal answered a call, which ends the failure of its route and any failure nothing answered; a
     * call the host reports failed with an answer, such as an error, on another route fails.
     *
     * @param  list<FailedHostCallData>  $reported
     */
    public function recordCallAnswered(string $route, array $reported, CarbonImmutable $at): void
    {
        $this->last_answered_at = $at;
        $answered = self::routeWithoutIds($route);
        // A kept failure nothing answered came from a report of the host, and any answer since proves it over.
        $reportedOver = $this->link_failure?->status === FailedHostCallData::UNANSWERED ? $this->link_failure->route : null;
        $isOver = fn (string $failed): bool => $failed === $answered || $failed === $reportedOver;

        if ($this->failing_route !== null && $isOver(self::routeWithoutIds($this->failing_route))) {
            $this->failing_since = null;
            $this->failing_route = null;
            $this->last_failure = null;
        }

        if ($this->link_failure !== null && $isOver($this->link_failure->route)) {
            $this->link_failure = null;
        }

        foreach ($reported as $call) {
            if ($call->wasUnanswered() || self::routeWithoutIds($call->route) === self::routeWithoutIds($route)) {
                continue;
            }

            $failedSince = CarbonImmutable::parse($call->since);
            $this->failing_since ??= $failedSince;
            $this->failing_route ??= $call->route;
            $this->last_failure = "{$call->route} answered {$call->status}: {$call->reason}";
            $this->noteLinkFailure($call->route, $call->status, $failedSince);
        }

        if ($reported !== []) {
            $this->reported_failures = FailedHostCallData::collect($reported, DataCollection::class);
        }

        $this->saveAndAssert();
        $this->raise(new HostCallAnswered($this->id));
    }

    /**
     * The host is revoked at the time given; its calls are refused from then on.
     */
    public function revokeAt(CarbonImmutable $time): void
    {
        $this->revoked_at = $time;
        $this->saveAndAssert();
        $this->raise(new HostRevoked($this->id));
    }

    /**
     * Keeps the instruction types the host's inventory says it carries out, and what its daemon can do.
     *
     * @param  list<string>  $capabilities
     */
    public function recordCapabilities(array $capabilities): void
    {
        $this->capabilities = $capabilities;
        $this->saveAndAssert();
        $this->raise(new HostCapabilitiesRecorded($this->id));
    }

    /**
     * Keeps the images the journal ordered this host to allow its containers, after the instruction was made.
     *
     * @param  list<string>  $images
     */
    public function allowImages(array $images): void
    {
        $this->allowed_images = $images;
        $this->saveAndAssert();
        $this->raise(new HostImagesAllowed($this->id));
    }

    /**
     * A host that restarted allows no image until the journal instructs it again.
     */
    public function forgetAllowedImages(): void
    {
        $this->allowed_images = [];
        $this->saveAndAssert();
        $this->raise(new HostAllowedImagesForgotten($this->id));
    }

    /**
     * Keeps the release the host's inventory named; the release an upgrade waited on ends that upgrade.
     */
    public function recordRelease(string $release): void
    {
        $this->release = $release;
        $matched = null;

        if ($this->upgrade_release === $release) {
            $matched = $this->upgrade_instruction_id;
            $this->upgrade_release = null;
            $this->upgrade_instruction_id = null;
        }

        $this->saveAndAssert();
        $this->raise(new HostReleaseRecorded($this->id, $release, $matched));
    }

    /**
     * The host is to move to the release once its processes ended; an earlier failure no longer stands.
     */
    public function awaitUpgrade(string $release): void
    {
        $this->upgrade_release = $release;
        $this->upgrade_instruction_id = null;
        $this->upgrade_failure = null;
        $this->saveAndAssert();
        $this->raise(new HostUpgradeAwaited($this->id));
    }

    /**
     * Keeps the upgrade instruction the journal made for the awaited release.
     */
    public function instructionUpgrade(string $instructionId): void
    {
        $this->upgrade_instruction_id = $instructionId;
        $this->saveAndAssert();
        $this->raise(new HostUpgradeInstructed($this->id));
    }

    /**
     * The upgrade the host awaits failed for the reason given; a host that awaits none is left as it is.
     */
    public function failAwaitedUpgrade(string $reason): void
    {
        if ($this->upgrade_instruction_id !== null) {
            $this->failUpgrade($this->upgrade_instruction_id, $reason);
        }
    }

    /**
     * The awaited upgrade of this instruction failed for the reason given; the host stays on the release it runs. A
     * failure of another instruction than the awaited one changes nothing.
     */
    public function failUpgrade(string $instructionId, string $reason): void
    {
        $release = $this->upgrade_release;

        if ($release === null || $this->upgrade_instruction_id !== $instructionId) {
            return;
        }

        $this->upgrade_release = null;
        $this->upgrade_instruction_id = null;
        $this->upgrade_failure = $reason;
        $this->saveAndAssert();
        $this->raise(new HostUpgradeFailed($this->id, $instructionId, $release));
    }

    /**
     * Keeps the host protocol version named by its inventory.
     */
    public function recordProtocol(int $protocol): void
    {
        $this->protocol = $protocol;
        $this->saveAndAssert();
        $this->raise(new HostProtocolRecorded($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the host runs starts of this placement: a contained host in containers, a local one on the host.
     */
    public function runsPlacement(ExecutionModeType $placement): bool
    {
        return $this->arrangement->isContained() === ($placement === ExecutionModeType::RequiredContainer);
    }

    /**
     * Whether a browser may take control of this host's terminals: the host carries out the key instructions the journal
     * types for it.
     */
    public function canCarryOutBrowserInput(): bool
    {
        return $this->canRun(HostInstructionType::WriteKeys);
    }

    /**
     * Whether the host carries out the instruction this type of browser input becomes: keys for text, named keys and pastes,
     * a resize, or private entry.
     */
    public function carriesOutBrowserInputOf(TerminalInputType $inputType): bool
    {
        return $this->canRun(match ($inputType) {
            TerminalInputType::Resize => HostInstructionType::Resize,
            TerminalInputType::Private => HostInstructionType::OpenPrivate,
            default => HostInstructionType::WriteKeys,
        });
    }

    /**
     * Whether the host is the relay of a project folder connected from a user's own machine, which runs its agents
     * there whatever this journal's own arrangement is: a binding names it, revoked or not.
     */
    public function isConnectedFolderRelay(): bool
    {
        return ProjectBinding::query()->acrossProjects()->onHost($this->id)->exists();
    }

    /**
     * Whether a folder lies inside one of the roots this host may start in.
     */
    public function permitsFolder(string $folder): bool
    {
        foreach ($this->start_roots as $root) {
            $root = rtrim($root, '/');

            if ($folder === $root || str_starts_with($folder, $root.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an answered call has anything to keep: a failure its route ends, failures the host reported, or a last
     * answer older than a minute, so a quiet host shows while a busy one writes its row once a minute.
     *
     * @param  list<FailedHostCallData>  $reported
     */
    public function hasAnswerToRecord(string $route, array $reported, CarbonImmutable $at): bool
    {
        return $route === $this->failing_route
            || $reported !== []
            || $this->last_answered_at === null
            || $this->last_answered_at->lt($at->subMinute());
    }

    /**
     * Whether the journal last ordered this host to allow exactly these images.
     *
     * @param  list<string>  $images
     */
    public function allowsImages(array $images): bool
    {
        return $this->allowed_images === $images;
    }

    /**
     * Whether an upgrade waits for the host's processes to end and has no instruction yet.
     */
    public function awaitsUpgradeInstruction(): bool
    {
        return $this->upgrade_release !== null && $this->upgrade_instruction_id === null;
    }

    /**
     * Whether the host carries out instructions of the type: a host that sent no inventory yet is taken to carry out all.
     */
    public function canRun(HostInstructionType $type): bool
    {
        return $this->capabilities === [] || in_array($type->value, $this->capabilities, true);
    }

    /**
     * Whether the host's daemon mounts one folder of a volume, as a start in a folder of a hosted volume needs.
     */
    public function mountsVolumeFolders(): bool
    {
        return in_array(self::VOLUME_FOLDER_CAPABILITY, $this->capabilities, true);
    }

    /**
     * Whether a writer may work in a Git worktree of its own on this host: its scoped Git view was proved.
     */
    public function provesWritableWorktrees(): bool
    {
        return in_array(self::WRITABLE_WORKTREE_CAPABILITY, $this->capabilities, true);
    }

    public function acceptsProtocol(int $protocol): bool
    {
        return $this->protocol === $protocol;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Whether the host's calls reach the journal: no genuine call failure and no failure for host control.
     */
    public function isReachable(): bool
    {
        return $this->link_failure === null && $this->failing_since === null;
    }

    /**
     * Whether an upgrade would interrupt nothing: none is awaited and no process lives on the host.
     */
    public function isIdleForUpgrade(): bool
    {
        return $this->upgrade_release === null && ! HostProcess::hasLiveOn($this);
    }

    /**
     * Whether a genuine call failure of the host began strictly before the cutoff.
     */
    public function hasLinkFailureBefore(CarbonImmutable $cutoff): bool
    {
        return $this->link_failure !== null && $this->link_failure->since->lt($cutoff);
    }

    /**
     * Whether the host is contained and last answered strictly before the cutoff.
     */
    public function hasContainedSilenceBefore(CarbonImmutable $cutoff): bool
    {
        return $this->arrangement->isContained()
            && $this->last_answered_at !== null
            && $this->last_answered_at->lt($cutoff);
    }

    // ----------[ Transformers ]----------

    /**
     * Where this host runs a driver's executable from: a connected relay opens only the sealed copies its installer made,
     * and a contained host runs it from the agent image.
     */
    public function executablePlace(): ExecutablePlace
    {
        if ($this->isConnectedFolderRelay()) {
            return ExecutablePlace::Sealed;
        }

        if ($this->arrangement->isContained()) {
            return ExecutablePlace::Image;
        }

        return ExecutablePlace::Host;
    }

    // ----------[ Answers ]----------

    public function expectedProtocol(): int
    {
        if ($this->isConnectedFolderRelay()) {
            return HostProtocol::RELAY;
        }

        return HostProtocol::ENROLLED;
    }

    /**
     * The instruction's signature the host checks: HMAC-SHA256, keyed by the host's instruction secret, of the instruction's id, number,
     * type, process, the SHA-256 of its payload and its expiry, one to a line.
     */
    public function signInstruction(HostInstruction $instruction): string
    {
        return InstructionSignature::of(
            $instruction->id,
            $instruction->sequence,
            $instruction->type->value,
            (string) $instruction->host_process_id,
            $instruction->payload,
            $instruction->expires_at->utc()->format('Y-m-d\\TH:i:s\\Z'),
            (string) $this->instruction_secret,
        );
    }

    /**
     * The folder a start the host was not asked for in a folder runs in: the first of its start roots; reading it on a
     * host with none fails.
     *
     * @throws HostUnavailable
     */
    public function startFolder(): string
    {
        $this->assertHasStartRoot();

        return $this->start_roots[0];
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an upgrade that would interrupt the host: one is already awaited, or a process lives on it.
     *
     * @throws HostUpgradeRefused
     */
    public function assertIdleUpgrade(): void
    {
        if (! $this->isIdleForUpgrade()) {
            throw HostUpgradeRefused::busy($this->id);
        }
    }

    /**
     * Refuses to open a process while the host waits on its upgrade.
     *
     * @throws HostUpgradeRefused
     */
    public function assertProcessCanOpen(): void
    {
        if ($this->upgrade_release !== null) {
            throw HostUpgradeRefused::alreadyAwaited($this->id);
        }
    }

    /**
     * Refuses a host that reports another arrangement than the one it was enrolled with.
     *
     * @throws HostArrangementRefused
     */
    public function assertEnrolledAs(ArrangementType $reported): void
    {
        if ($reported !== $this->arrangement) {
            throw HostArrangementRefused::unlikeEnrollment($reported, $this->arrangement);
        }
    }

    /**
     * Refuses the secret of a revoked host.
     *
     * @throws HostCredentialRefused
     */
    private function assertNotRevoked(): void
    {
        if ($this->isRevoked()) {
            throw HostCredentialRefused::revoked();
        }
    }

    /**
     * Refuses a host with no start folder declared.
     *
     * @throws HostUnavailable
     */
    private function assertHasStartRoot(): void
    {
        if (($this->start_roots[0] ?? null) === null) {
            throw HostUnavailable::withoutStartFolder($this->id);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The stored form of a host secret: its hash, so the secret itself is never kept.
     */
    public static function digestOf(string $secret): string
    {
        return hash('sha256', $secret);
    }

    /**
     * Keeps the first failing time of the host's failing route and the status of its latest failure; a failure on
     * another route leaves the kept one, which only an answer on its own route ends.
     */
    private function noteLinkFailure(string $route, int $status, CarbonImmutable $at): void
    {
        $normalised = self::routeWithoutIds($route);
        $kept = $this->link_failure;

        if ($kept !== null && $kept->route !== $normalised) {
            return;
        }

        $this->link_failure = new HostLinkFailure($normalised, $kept->since ?? $at, $status);
    }

    /**
     * A host route with each record id in its path left out and its query dropped, such as /host/instructions/{id}.
     */
    private static function routeWithoutIds(string $route): string
    {
        $path = explode('?', $route, 2)[0];

        return (string) preg_replace('#/[0-9a-z]{26}(?=/|$)#', '/{id}', $path);
    }

    // ----------[ Queries ]----------

    /**
     * The release a host runs, as its inventory last named it; none before it reported one.
     */
    public static function resolveReleaseOf(string $hostId): string|null
    {
        return self::query()->whereKey($hostId)->value('release');
    }

    /**
     * The secret the host's instructions are signed with, worked out from its credential the way the host works it out, so
     * enrolment hands over nothing more.
     */
    public static function resolveInstructionSecretOf(string $credential): string
    {
        return hash_hmac('sha256', self::INSTRUCTION_SECRET_CONTEXT, $credential);
    }

    /**
     * The enrolled host of the installation name, locked, not revoked and serving no connected project; none before
     * the name is enrolled.
     */
    public static function findLockedEnrolledNamed(string $name): self|null
    {
        return self::query()->enrolled()->unrevoked()->withInstallationName($name)->lockForUpdate()->first();
    }

    /**
     * Every host not yet revoked under the installation name, locked until the transaction ends.
     *
     * @return list<self>
     */
    public static function findLockedUnrevokedNamed(string $name): array
    {
        return array_values(self::query()->unrevoked()->withInstallationName($name)->lockForUpdate()->get()->all());
    }

    /**
     * The host, locked until the transaction ends, so its host-wide instructions are numbered one at a time.
     */
    public static function findLocked(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The hosts whose heartbeat went silent before the moment and that show no failure yet.
     *
     * @return list<self>
     */
    public static function findSilentSince(CarbonImmutable $since): array
    {
        return array_values(self::query()->unrevoked()->silentSince($since)->lockForUpdate()->get()->all());
    }

    /**
     * The hosts, locked, whose awaited upgrade instruction was answered done before the moment while no inventory has named
     * the release it brings.
     *
     * @return list<self>
     */
    public static function findUpgradesAnsweredDoneBefore(CarbonImmutable $before): array
    {
        return array_values(self::query()->unrevoked()
            ->upgradeAnsweredDoneBefore($before)
            ->lockForUpdate()
            ->get()
            ->all());
    }

    /**
     * The host a secret belongs to, if it is enrolled and not revoked.
     *
     * @throws HostCredentialRefused
     */
    public static function findForSecret(string $secret): self
    {
        $host = self::query()->withSecret($secret)->firstOr(HostCredentialRefused::throwing()->unknown());
        $host->assertNotRevoked();

        return $host;
    }

    /**
     * The host that holds the journal's own project volumes: the first serving enrolled host that runs agents in
     * containers and relays no connected folder; none while the journal has no such host.
     *
     * @return Option<self>
     */
    public static function findImportHost(): Option
    {
        foreach (self::findServingEnrolled() as $host) {
            if ($host->arrangement->isContained() && ! $host->isConnectedFolderRelay()) {
                return new Some($host);
            }
        }

        return None::create();
    }

    /**
     * Whether a serving host runs agents on the machine itself rather than in containers, so a new chat's agent can be
     * placed there.
     */
    public static function hasMachineHost(): bool
    {
        return self::findMachineHost()->isDefined();
    }

    /**
     * The serving host that runs on the machine itself, outside containers and relaying no connected folder; none
     * while the journal has no such host.
     *
     * @return Option<self>
     */
    public static function findMachineHost(): Option
    {
        foreach (self::findServingEnrolled() as $host) {
            if (! $host->arrangement->isContained() && ! $host->isConnectedFolderRelay()) {
                return new Some($host);
            }
        }

        return None::create();
    }

    /**
     * Whether a serving host that runs agents in containers proved its scoped Git view for a writer, so an agent of
     * the journal's own environment can work in a worktree of its own.
     */
    public static function hasProvedInstallationWorktrees(): bool
    {
        return array_any(
            self::findServingEnrolled(),
            fn (self $host) => $host->arrangement->isContained() && $host->provesWritableWorktrees(),
        );
    }

    /**
     * The enrolled hosts that are not revoked; an installation has a handful.
     *
     * @return list<self>
     */
    public static function findServingEnrolled(): array
    {
        return array_values(
            self::query()
                ->unrevoked()
                ->enrolled()
                ->get()
                ->all(),
        );
    }

    /**
     * Where a main start of the frozen source runs.
     *
     * @throws HostUnavailable
     * @throws StartRefused
     */
    public static function resolveRunningStart(
        FrozenWorkspace $workspace,
        string $driver,
        ExecutionModeType $placement,
        DriverType $driverType,
    ): StartPlace {
        return match ($workspace->sourceType) {
            ProjectSourceType::Installation => self::installationStart($driver, $placement, $driverType),
            ProjectSourceType::Binding => ProjectBinding::findServingStart($workspace, $placement)->start_place,
            ProjectSourceType::Import => ProjectImport::resolveImportStart($workspace->sourceId, $placement),
        };
    }

    private static function installationStart(
        string $driver,
        ExecutionModeType $placement,
        DriverType $driverType,
    ): StartPlace {
        $host = new Collection(self::findServingEnrolled())->first(
            fn (self $host) => $host->runsPlacement($placement),
            HostUnavailable::throwing()->forStart($driver, $driverType),
        );

        return new StartPlace($host->id, $host->startFolder());
    }

    public static function resolveScratchStart(
        Agent $agent,
        string $driver,
        ExecutionModeType $placement,
        DriverType $driverType,
    ): StartPlace {
        $query = self::query()->availableForScratch($placement);
        $kept = $agent->scratch_host_id;

        if ($kept !== null) {
            $previous = self::query()->find($kept);

            if ($previous?->isRevoked() !== true) {
                $query->whereKey($kept);
            }
        }

        $host = $query->byScratchHostId()->firstOr(HostUnavailable::throwing()->forStart($driver, $driverType));

        return new StartPlace($host->id, $host->scratchFolderFor($agent));
    }

    public function scratchFolderFor(Agent $agent): string
    {
        return RelativeWorkspacePath::agentScratch($agent->id)->under(rtrim($this->startFolder(), '/'));
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byScratchHostId(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableForScratch(Builder $query, ExecutionModeType $placement): void
    {
        $arrangement = $placement === ExecutionModeType::RequiredContainer
            ? ArrangementType::Contained
            : ArrangementType::Local;

        $query->unrevoked()->enrolled()->reachable()->where('arrangement', $arrangement);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reachable(Builder $query): void
    {
        $query->whereNull('failing_since')->whereNull('link_failure');
    }

    /**
     * Hosts enrolled to run this journal's own agents: no project binding names them, so none is a folder's relay.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function enrolled(Builder $query): void
    {
        $query->whereNotExists(
            fn (QueryBuilder $bindings) => $bindings
                ->from('project_bindings')
                ->whereColumn('project_bindings.host_id', 'hosts.id'),
        );
    }

    /**
     * The host that holds the secret.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSecret(Builder $query, string $secret): void
    {
        $query->where('credential_hash', self::digestOf($secret));
    }

    /**
     * The hosts that run agents in containers.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function contained(Builder $query): void
    {
        $query->where('arrangement', ArrangementType::Contained);
    }

    /**
     * The hosts not revoked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unrevoked(Builder $query): void
    {
        $query->whereNull('revoked_at');
    }

    /**
     * The hosts most recently updated first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function recentlyUpdatedFirst(Builder $query): void
    {
        $query->latest('updated_at');
    }

    /**
     * The rows by failing since.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byFailingSince(Builder $query): void
    {
        $query->orderBy('failing_since');
    }

    /**
     * The hosts whose calls fail, or that answered nothing since the cutoff.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreachableSince(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->where(
            fn (Builder $hosts) => $hosts->whereNotNull('failing_since')->orWhere('last_answered_at', '<', $cutoff),
        );
    }

    /**
     * The hosts failing since before the first moment, and the contained hosts that answered nothing since the second.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function failingOrQuiet(Builder $query, CarbonImmutable $failingSince, CarbonImmutable $quietSince): void
    {
        $query->where(fn (Builder $hosts) => $hosts
            ->where('failing_since', '<', $failingSince)
            ->orWhere(fn (Builder $quiet) => $quiet
                ->where('arrangement', ArrangementType::Contained)
                ->where('last_answered_at', '<', $quietSince)));
    }

    /**
     * The hosts whose inventory named a release other than the given one; a contained host runs the deploy's own
     * runner image, which no release replaces, so it is never behind one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningAnotherReleaseThan(Builder $query, string $release): void
    {
        $query->where('arrangement', '!=', ArrangementType::Contained)
            ->whereNotNull('release')
            ->where('release', '!=', $release);
    }

    /**
     * The hosts whose heartbeat went silent before the moment and that show no failure yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function silentSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('last_heartbeat_at', '<', $since)->whereNull('failing_since');
    }

    /**
     * The hosts whose genuine call failure began strictly before the cutoff, one row each.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function linkFailingBefore(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->whereNotNull('link_failure')->whereRaw("(link_failure->>'since')::timestamptz < ?", [$cutoff]);
    }

    /**
     * The contained hosts that last answered strictly before the cutoff, one row each.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function containedSilentBefore(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->where('arrangement', ArrangementType::Contained->value)->where('last_answered_at', '<', $cutoff);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withInstallationName(Builder $query, string $name): void
    {
        $query->where('installation_name', $name);
    }

    /**
     * The hosts awaiting an upgrade whose instruction was answered done before the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upgradeAnsweredDoneBefore(Builder $query, CarbonImmutable $before): void
    {
        $query->whereNotNull('upgrade_release')
            ->whereIn('upgrade_instruction_id', HostInstruction::query()->answeredDoneBefore($before)->ids());
    }
}
