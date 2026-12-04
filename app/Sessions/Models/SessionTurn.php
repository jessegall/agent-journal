<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Events\SessionTurnContainerReserved;
use App\Sessions\Events\SessionTurnPromptAccepted;
use App\Sessions\Events\SessionTurnRecorded;
use App\Sessions\Events\SessionTurnStartClaimed;
use App\Sessions\Events\SessionTurnWatched;
use App\Sessions\Resources\SessionTurnResource;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * One turn of a session, reserved under its request's id: a session holds one live turn at a time through its live
 * claim, so a repeated or racing reservation leaves exactly one durable winner, and the attempt's container is named
 * by the request for every try.
 *
 * @property CarbonImmutable|null $launch_claimed_at
 * @property string|null $credential_folder
 * @property CarbonImmutable|null $last_watched_at
 * @property string $id
 * @property string $session_id
 * @property int $runtime_generation
 * @property int|null $folder_generation
 * @property string $container_name
 * @property string|null $container_start_digest
 * @property string|null $live_session_claim
 * @property SessionTurnStatus $status
 * @property string $prompt
 * @property string|null $prompt_digest
 * @property CarbonImmutable|null $prompt_accepted_at
 * @property string|null $container_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('session_turns')]
final class SessionTurn extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRows;
    use Linkable;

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
            'last_watched_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the request's turn and answers the winner: the same request again answers its own row, and a request
     * meeting another live turn of the session answers nothing. A session started before its policy was frozen takes
     * no turn: it must be started fresh.
     *
     * @throws StartRefused
     */
    public static function create(TurnRequest $request): self|null
    {
        self::assertPolicyFrozen($request->sessionId);

        $turn = new self();
        $turn->id = $request->id;
        $turn->session_id = $request->sessionId;
        $turn->runtime_generation = $request->runtimeGeneration;
        $turn->folder_generation = $request->folderGeneration;
        $turn->container_name = $request->containerName();
        $turn->live_session_claim = $request->sessionId;
        $turn->status = SessionTurnStatus::Reserved;
        $turn->prompt = $request->prompt;
        $turn->prompt_digest = self::digestOf($request->prompt);

        if ($turn->insertIfAbsent()) {
            $turn->raise(new SessionTurnRecorded($turn->id, $turn->session_id, SessionTurnStatus::Reserved));
        }

        return self::findOfRequest($request->id);
    }

    // ----------[ Mutations ]----------

    /**
     * Records the immutable start descriptor before the turn's container is created.
     */
    public function reserveContainerStart(string $digest): void
    {
        $this->container_start_digest = $digest;
        $this->saveAndAssert();
        $this->raise(new SessionTurnContainerReserved($this->id, $this->session_id));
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
        if ($this->prompt_accepted_at !== null || $this->prompt_digest !== self::digestOf($submitted)) {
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SessionTurnResource
    {
        return SessionTurnResource::from($this);
    }

    // ----------[ Asserts ]----------

    public function assertContainerStart(string $digest): void
    {
        if ($this->container_start_digest !== $digest) {
            throw StartRefused::changedContainer($this->container_name);
        }
    }

    /**
     * @throws StartRefused when the session started before its policy was frozen, so it must be started fresh
     */
    private static function assertPolicyFrozen(string $sessionId): void
    {
        if (! SessionPolicy::hasPolicyOf($sessionId)) {
            throw StartRefused::withoutFrozenPolicy($sessionId);
        }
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

    // ----------[ Queries ]----------

    public static function findById(string $turnId): self
    {
        return self::query()->whereKey($turnId)->firstOrFail();
    }

    public static function findLockedReservation(string $turnId): self|null
    {
        return self::query()->whereKey($turnId)->reserved()->lockForUpdate()->first();
    }

    /**
     * @return list<string>
     */
    public static function resolveReservedIds(): array
    {
        $ids = self::query()->reserved()->oldestFirst()->limit(100)->pluck('id');

        return array_values($ids->all());
    }

    /**
     * @return list<string>
     */
    public static function resolveUnwatchedIds(): array
    {
        $before = CarbonImmutable::now()->subMinute();
        $ids = self::query()->unwatchedSince($before)->oldestFirst()->limit(100)->pluck('id');

        return array_values($ids->all());
    }

    public static function findOfRequest(string $requestId): self|null
    {
        return self::query()->whereKey($requestId)->first();
    }

    /**
     * The turn of the request when it is a turn of this session, or null.
     */
    public static function findOfRequestIn(string $requestId, string $sessionId): self|null
    {
        return self::query()->whereKey($requestId)->ofSession($sessionId)->first();
    }

    /**
     * The session's live turn, reserved or running, if it has one.
     */
    public static function findLiveOf(string $sessionId): self|null
    {
        return self::query()->liveOf($sessionId)->first();
    }

    /**
     * Whether the session had a turn admitted.
     */
    public static function hasTurnsOf(string $sessionId): bool
    {
        return self::query()->ofSession($sessionId)->exists();
    }

    /**
     * The ids of the sessions that had a turn admitted, are still running and were not asked to leave.
     *
     * @return list<string>
     */
    public static function resolveAdmittedLiveSessionIds(): array
    {
        $ids = self::query()->inLiveSessions()->pluck('session_id')->map(strval(...))->all();

        return array_values(array_unique($ids));
    }

    /**
     * Whether any turn of the session ran in a container, which is when the session has a work container to end.
     */
    public static function hasContainerInSession(string $sessionId): bool
    {
        return self::query()->ofSession($sessionId)->ranInContainer()->exists();
    }

    /**
     * The turns of these sessions, oldest first, at most the limit.
     *
     * @param  list<string>  $ids
     * @return list<self>
     */
    public static function findOfSessions(array $ids, int $limit): array
    {
        return array_values(self::query()->ofSessions($ids)->oldestFirst()->limit($limit)->get()->all());
    }

    // ----------[ Scopes ]----------

    /**
     * The turns that started a container.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ranInContainer(Builder $query): void
    {
        $query->whereNotNull('container_id');
    }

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
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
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
    protected function liveOf(Builder $query, string $sessionId): void
    {
        $query->where('live_session_claim', $sessionId);
    }
}
