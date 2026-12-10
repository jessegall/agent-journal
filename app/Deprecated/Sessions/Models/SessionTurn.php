<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Agents\Models\AgentRestart;
use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Concerns\FiltersBySessions;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Sessions\Data\TurnFailure;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Enums\SessionTurnStatus;
use App\Deprecated\Sessions\Enums\TurnStage;
use App\Deprecated\Sessions\Events\AgentContainerReserved;
use App\Deprecated\Sessions\Events\SessionTurnPromptAccepted;
use App\Deprecated\Sessions\Events\SessionTurnRecorded;
use App\Deprecated\Sessions\Events\SessionTurnStageRecorded;
use App\Deprecated\Sessions\Events\SessionTurnStartClaimed;
use App\Deprecated\Sessions\Events\SessionTurnWatched;
use App\Deprecated\Sessions\Events\TurnThinkingChanged;
use App\Deprecated\Sessions\Models\Concerns\Api\SessionTurnRelationApi;
use App\Deprecated\Sessions\Resources\SessionTurnResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;
use App\Deprecated\Sessions\Models\TurnOriginReceipt;
use App\Deprecated\Sessions\Models\TurnDispatch;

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
 * @property CarbonImmutable|null $container_up_at
 * @property CarbonImmutable|null $driver_ready_at
 * @property CarbonImmutable|null $provider_completed_at
 * @property CarbonImmutable|null $reply_delivered_at
 * @property string|null $driver_generation
 * @property string|null $reply_inbox_id
 * @property string $thinking_text
 * @property int $thinking_sequence
 * @property int $thinking_revision
 * @property bool $is_thinking_truncated
 * @property CarbonImmutable|null $reply_unrouted_at
 * @property TurnFailure|null $failure
 * @property-read Collection<int, AgentRestart> $agentRestarts
 * @property-read int|null $agent_restarts_count
 * @property-read AgentSession $agentSession
 * @property-read AgentRestart|null $killingRestart
 * @property-read TurnOriginReceipt|null $newestCarriedMessage
 * @property-read Collection<int, TurnOriginReceipt> $originReceipts
 * @property-read int|null $origin_receipts_count
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 * @property-read TurnDispatch $turnDispatch
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('session_turns')]
final class SessionTurn extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use FiltersBySessions;
    use Linkable;
    use SessionTurnRelationApi;

    /**
     * The most bytes of thinking a turn keeps to show.
     */
    public const int THINKING_BYTE_LIMIT = 65536;

    /**
     * The runtime generation a new turn runs under.
     */
    private const int FIRST_RUNTIME_GENERATION = 1;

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
            'container_up_at' => 'immutable_datetime',
            'driver_ready_at' => 'immutable_datetime',
            'provider_completed_at' => 'immutable_datetime',
            'reply_delivered_at' => 'immutable_datetime',
            'reply_unrouted_at' => 'immutable_datetime',
            'failure' => TurnFailure::class,
            'thinking_sequence' => 'integer',
            'thinking_revision' => 'integer',
            'is_thinking_truncated' => 'boolean',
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
     * The attempt's container started under the reserved name, or the kept driver generation took the turn.
     */
    public function run(string $containerId, string|null $driverGeneration = null): void
    {
        if ($this->status !== SessionTurnStatus::Reserved) {
            return;
        }

        $now = CarbonImmutable::now();

        $this->container_id = $containerId;
        $this->driver_generation = $driverGeneration;
        $this->container_up_at = $now;
        $this->last_watched_at = $now;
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
        if ($this->status->isLive()) {
            $this->provider_completed_at = CarbonImmutable::now();
        }

        $this->closeAs(SessionTurnStatus::Exited);
    }

    /**
     * The driver reported a stage of the turn: its moment is kept the first time only.
     */
    public function recordStage(TurnStage $stage): void
    {
        $column = $stage->column();

        if ($this->getAttribute($column) !== null) {
            return;
        }

        $this->setAttribute($column, CarbonImmutable::now());
        $this->saveAndAssert();
        $this->raise(new SessionTurnStageRecorded($this->id, $this->session_id, $stage));
    }

    /**
     * The attempt failed and keeps why; the session may take its next turn. A failure of unknown outcome closes the
     * turn so, and its work is not offered again by itself.
     */
    public function fail(TurnFailure $failure): void
    {
        if (! $this->status->isLive()) {
            return;
        }

        $this->failure = $failure;
        $this->closeAs($failure->category->closingStatus());
    }

    /**
     * The digest a prompt is compared by: its text without the line breaks a driver may add around it.
     */
    private static function digestOf(string $prompt): string
    {
        return hash('sha256', trim($prompt));
    }

    /**
     * Adds a batch of the thinking the provider shows, the first time its sequence comes. Past the display limit the
     * thinking keeps only whole characters and is marked truncated, and later batches only move the sequence on.
     */
    public function recordThinking(int $sequence, string $text): void
    {
        $isRecorded = $sequence <= $this->thinking_sequence;

        if ($isRecorded) {
            return;
        }

        $isChanged = $this->keepThinking($text);
        $this->thinking_sequence = $sequence;
        $this->saveAndAssert();

        if ($isChanged) {
            $this->raise($this->thinkingChanged());
        }
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the turn has taken the origin's work already.
     */
    public function hasOriginReceiptFor(string $originKey): bool
    {
        return $this->originReceipts->contains('origin_key', $originKey);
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

    /**
     * Whether the turn runs now.
     */
    public function isRunning(): bool
    {
        return $this->status === SessionTurnStatus::Running;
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

    /**
     * The receipt of this origin, none when the turn does not answer it.
     *
     * @return Option<TurnOriginReceipt>
     */
    public function receiptOfOrigin(string $originKey): Option
    {
        $receipt = $this->originReceipts->firstWhere('origin_key', $originKey);

        return Option::fromValue($receipt);
    }

    /**
     * The inboxes of the messages the turn carried, each once.
     *
     * @return list<string>
     */
    public function carriedInboxIds(): array
    {
        $inboxIds = $this->originReceipts->pluck('inbox_id')->filter()->unique();

        return array_values($inboxIds->all());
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
     * The receipt of the newest message the turn carried.
     *
     * @return HasOne<TurnOriginReceipt, $this>
     */
    public function newestCarriedMessage(): HasOne
    {
        return $this->hasOne(TurnOriginReceipt::class, 'turn_id')->ofMany('message_number', 'max');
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

    /**
     * @return HasMany<AgentRestart, $this>
     */
    public function agentRestarts(): HasMany
    {
        return $this->hasMany(AgentRestart::class, 'turn_id');
    }

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    /**
     * @return BelongsTo<TurnDispatch, $this>
     */
    public function turnDispatch(): BelongsTo
    {
        return $this->belongsTo(TurnDispatch::class, 'id', 'id');
    }

    // ----------[ Internals ]----------

    /**
     * Adds what fits of the text to the thinking, marks it truncated when some did not fit, and moves its revision on
     * when either changed; answers whether it changed.
     */
    private function keepThinking(string $text): bool
    {
        $kept = mb_strcut($text, 0, $this->thinkingCapacity(), 'UTF-8');
        $isNewlyTruncated = ! $this->is_thinking_truncated && strlen($kept) < strlen($text);
        $isChanged = $kept !== '' || $isNewlyTruncated;

        $this->thinking_text .= $kept;
        $this->is_thinking_truncated = $this->is_thinking_truncated || $isNewlyTruncated;
        $this->thinking_revision += $isChanged ? 1 : 0;

        return $isChanged;
    }

    private function thinkingChanged(): TurnThinkingChanged
    {
        return new TurnThinkingChanged($this->id, $this->session_id, $this->thinking_revision, $this->reply_inbox_id);
    }

    /**
     * The bytes of thinking the turn can still keep; none once its thinking was cut at the limit.
     */
    private function thinkingCapacity(): int
    {
        if ($this->is_thinking_truncated) {
            return 0;
        }

        return max(0, self::THINKING_BYTE_LIMIT - strlen($this->thinking_text));
    }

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
        $this->runtime_generation = self::FIRST_RUNTIME_GENERATION;
        $this->folder_generation = null;
        $this->container_name = $request->containerName();
        $this->live_session_claim = $request->sessionId;
        $this->status = SessionTurnStatus::Reserved;
        $this->prompt = $request->prompt;
        $this->prompt_digest = self::digestOf($request->prompt);
        $this->reply_inbox_id = $request->replyInboxId;
    }

    // ----------[ Scopes ]----------

    /**
     * Turns that showed thinking, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function showingThinking(Builder $query): void
    {
        $query->where('thinking_revision', '>', 0)->latest();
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

    /**
     * Whether these are exactly the words of the prompt the turn was admitted with.
     */
    public function isPromptOf(string $submitted): bool
    {
        return $this->prompt_digest === self::digestOf($submitted);
    }

    /**
     * @phpstan-assert-if-false =null $this->prompt_accepted_at
     */
    public function hasAcceptedPrompt(): bool
    {
        return $this->prompt_accepted_at !== null;
    }

    private function hasUnacceptablePrompt(string $submitted): bool
    {
        return $this->hasAcceptedPrompt() || ! $this->isPromptOf($submitted);
    }
}
