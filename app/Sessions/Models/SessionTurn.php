<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Concerns\BelongsToSession;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\AgentContainerBound;
use App\Sessions\Events\AgentContainerReserved;
use App\Sessions\Events\AgentContainerStartClaimed;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\SessionTurnStartClaimed;
use App\Sessions\Events\SessionTurnWatched;
use App\Sessions\Models\Concerns\Api\SessionTurnRelationApi;
use App\Sessions\Resources\SessionTurnResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One turn of a session, reserved under its request's id: a session holds one live turn at a time through its live
 * claim, so a repeated or racing reservation leaves exactly one durable winner, and the attempt's container is named
 * by the request for every try.
 *
 * @property string $id
 * @property string $session_id
 * @property int $runtime_generation
 * @property int|null $folder_generation
 * @property string $container_name
 * @property string|null $live_session_claim
 * @property SessionTurnStatus $status
 * @property string $prompt
 * @property string|null $container_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $prompt_digest
 * @property CarbonImmutable|null $prompt_accepted_at
 * @property string|null $container_start_digest
 * @property CarbonImmutable|null $launch_claimed_at
 * @property CarbonImmutable|null $last_watched_at
 * @property string|null $credential_folder
 * @property CarbonImmutable|null $start_claimed_at
 * @property-read AgentRestart|null $killingRestart
 * @property-read Collection<int, TurnOriginReceipt> $originReceipts
 * @property-read int|null $origin_receipts_count
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 */
#[Table('session_turns')]
final class SessionTurn extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use Linkable;
    use SessionTurnRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'runtime_generation' => 'integer',
            'folder_generation' => 'integer',
            'status' => SessionTurnStatus::class,
            'prompt_accepted_at' => 'immutable_datetime',
            'launch_claimed_at' => 'immutable_datetime',
            'start_claimed_at' => 'immutable_datetime',
            'last_watched_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the request's turn. The caller has checked the session's frozen policy, and that neither the request
     * nor the session has a live turn yet.
     */
    public static function create(AgentSession $session, TurnRequest $request): self
    {
        $turn = new self();
        $turn->prepare($session, $request);

        $turn->saveAndAssert();

        $turn->raise(new SessionTurnRecorded($turn->id, $turn->session_id, SessionTurnStatus::Reserved));

        return $turn;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the immutable start descriptor before the turn's container is created.
     */
    public function reserveContainerStart(string $digest): void
    {
        $this->container_start_digest = $digest;
        $this->saveAndAssert();
        $this->raise(new AgentContainerReserved($this->id, $this->session_id));
    }

    /**
     * Binds the reserved turn to the container made for it, once; binding the same container again answers yes.
     */
    public function bindContainer(string $containerId): bool
    {
        if ($this->hasNoReservedContainerStart()) {
            return false;
        }

        if ($this->container_id !== null) {
            return $this->container_id === $containerId;
        }

        $this->container_id = $containerId;
        $this->saveAndAssert();
        $this->raise(new AgentContainerBound($this->id, $this->session_id));

        return true;
    }

    /**
     * Claims the one start of the bound container, so only the first claim for it starts the container.
     */
    public function claimContainerStart(string $containerId): bool
    {
        if ($this->hasUnclaimableContainerStart($containerId)) {
            return false;
        }

        $this->start_claimed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new AgentContainerStartClaimed($this->id, $this->session_id));

        return true;
    }

    /**
     * Keeps the credential folder selected for this reservation's first start.
     */
    public function claimStart(string $credentialFolder): void
    {
        if ($this->launch_claimed_at !== null) {
            return;
        }

        $this->credential_folder = $credentialFolder;
        $this->launch_claimed_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SessionTurnStartClaimed($this->id, $this->session_id));
    }

    /**
     * Keeps the observation time so the sweep can find turns no worker watches.
     */
    public function recordWatch(): void
    {
        $this->last_watched_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SessionTurnWatched($this->id, $this->session_id));
    }

    /**
     * The attempt's container started under the reserved name.
     */
    public function run(string $containerId): void
    {
        if ($this->status !== SessionTurnStatus::Reserved) {
            return;
        }

        $this->container_id = $containerId;
        $this->last_watched_at = CarbonImmutable::now();
        $this->settleAs(SessionTurnStatus::Running);
    }

    /**
     * The driver's prompt hook handed in this prompt: when it is exactly the turn's own, the turn's work reached the
     * agent. Another prompt, or the same one again, changes nothing.
     */
    public function acceptPrompt(string $submitted): void
    {
        if ($this->hasUnacceptablePrompt($submitted)) {
            return;
        }

        $this->prompt_accepted_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new SessionTurnPromptAccepted($this->id, $this->session_id));
    }

    /**
     * A prompt typed in a terminal session's own terminal: the turn it opens runs at once, its prompt already handed in.
     */
    public function observePrompt(): void
    {
        if ($this->status !== SessionTurnStatus::Reserved) {
            return;
        }

        $this->prompt_accepted_at = CarbonImmutable::now();
        $this->settleAs(SessionTurnStatus::Running);
        $this->raise(new SessionTurnPromptAccepted($this->id, $this->session_id));
    }

    /**
     * The attempt's container exited; the session may take its next turn.
     */
    public function exit(): void
    {
        $this->closeAs(SessionTurnStatus::Exited);
    }

    /**
     * The attempt could not run; the session may take its next turn.
     */
    public function fail(): void
    {
        $this->closeAs(SessionTurnStatus::Failed);
    }

    /**
     * The digest a prompt is compared by: its text without the line breaks a driver may add around it.
     */
    private static function digestOf(string $prompt): string
    {
        return hash('sha256', trim($prompt));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the turn has taken the origin's work already.
     */
    public function hasOriginReceiptFor(string $originKey): bool
    {
        return $this->originReceipts->contains('origin_key', $originKey);
    }

    public function canStartBoundContainer(string $containerId): bool
    {
        return $this->status === SessionTurnStatus::Reserved && $this->container_id === $containerId
            && $this->prompt_accepted_at === null;
    }

    public function canReleaseUnclaimedContainerOf(string $sessionId): bool
    {
        return $this->session_id === $sessionId && ! $this->status->isLive() && $this->start_claimed_at === null
            && $this->container_id === null && $this->prompt_accepted_at === null;
    }

    /**
     * Whether a restart asked for the turn to be killed.
     */
    public function wasKilled(): bool
    {
        return $this->killingRestart !== null;
    }

    /**
     * Whether the turn's reservation still stands: it has not started, ended or failed.
     */
    public function isReserved(): bool
    {
        return $this->status === SessionTurnStatus::Reserved;
    }

    // ----------[ Getters ]----------

    /**
     * Which of these origin keys the turn already received.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function receivedOrigins(array $keys): array
    {
        $received = $this->originReceipts->pluck('origin_key')->all();
        $kept = array_intersect($keys, $received);

        return array_values($kept);
    }

    public function asResource(): SessionTurnResource
    {
        return SessionTurnResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    /**
     * The origins of the work the turn was offered, each received once.
     *
     * @return HasMany<TurnOriginReceipt, $this>
     */
    public function originReceipts(): HasMany
    {
        return $this->hasMany(TurnOriginReceipt::class, 'turn_id');
    }

    /**
     * The restart that asked for the turn to be killed, none when nobody did.
     *
     * @return HasOne<AgentRestart, $this>
     */
    public function killingRestart(): HasOne
    {
        return $this->hasOne(AgentRestart::class, 'turn_id')->whereNotNull('kill_requested_at');
    }

    // ----------[ Internals ]----------

    /**
     * Ends a live turn as exited or failed and frees the session's claim.
     */
    private function closeAs(SessionTurnStatus $status): void
    {
        if ($this->status->isLive()) {
            $this->live_session_claim = null;
            $this->settleAs($status);
        }
    }

    private function settleAs(SessionTurnStatus $status): void
    {
        $this->status = $status;
        $this->saveAndAssert();
        $this->raise(new SessionTurnRecorded($this->id, $this->session_id, $status));
    }

    private function prepare(AgentSession $session, TurnRequest $request): void
    {
        $this->id = $request->id;
        $this->session_id = $session->id;
        $this->runtime_generation = $request->runtimeGeneration;
        $this->folder_generation = $request->folderGeneration;
        $this->container_name = $request->containerName();
        $this->live_session_claim = $request->sessionId;
        $this->status = SessionTurnStatus::Reserved;
        $this->prompt = $request->prompt;
        $this->prompt_digest = self::digestOf($request->prompt);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function reserved(Builder $query): void
    {
        $query->where('status', SessionTurnStatus::Reserved);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unwatchedSince(Builder $query, CarbonImmutable $before): void
    {
        $query->where('status', SessionTurnStatus::Running)
            ->whereNotNull('container_id')
            ->where(fn (Builder $watch) => $watch->whereNull('last_watched_at')->orWhere('last_watched_at', '<', $before));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function boundTo(Builder $query, string $containerId): void
    {
        $query->where('container_id', $containerId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofSessions(Builder $query, array $ids): void
    {
        $query->whereIn('session_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function createdSince(Builder $query, CarbonImmutable $since): void
    {
        $query->where('created_at', '>=', $since);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * Turns of sessions that are still running and were not asked to leave.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inLiveSessions(Builder $query): void
    {
        $query->whereIn('session_id', AgentSession::query()->staying()->ids());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->whereNotNull('live_session_claim');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function liveOf(Builder $query, string $sessionId): void
    {
        $query->where('live_session_claim', $sessionId);
    }

    /** @phpstan-assert-if-false !=null $this->container_start_digest */
    private function hasNoReservedContainerStart(): bool
    {
        return $this->status !== SessionTurnStatus::Reserved || $this->container_start_digest === null;
    }

    /** @phpstan-assert-if-false =null $this->start_claimed_at */
    private function hasUnclaimableContainerStart(string $containerId): bool
    {
        return ! $this->canStartBoundContainer($containerId) || $this->start_claimed_at !== null;
    }

    /** @phpstan-assert-if-false =null $this->prompt_accepted_at */
    private function hasUnacceptablePrompt(string $submitted): bool
    {
        return $this->prompt_accepted_at !== null || $this->prompt_digest !== self::digestOf($submitted);
    }
}
