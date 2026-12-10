<?php

declare(strict_types=1);

namespace Domain\Problems\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\Linkable;
use App\Messages\Models\Message;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalModel;
use App\Records\Models\Link;
use App\Records\RecordMetadata;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Events\ProblemChanged;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Concerns\Api\ProblemRelationApi;
use Domain\Problems\Policies\ProblemPolicy;
use Domain\Problems\Resources\ProblemResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * One occurrence of a problem: open while its subject's active key is set, then fixed by the journal or cleared by
 * itself; every change advances its version, which the owner's actions name.
 *
 * @property string $id
 * @property string|null $active_key
 * @property ProblemObservation $observation
 * @property string $fingerprint
 * @property CarbonImmutable $since
 * @property int $version
 * @property ProblemStatus $status
 * @property CarbonImmutable|null $closed_at
 * @property string|null $closed_reason
 * @property string|null $recipient_type
 * @property string|null $recipient_id
 * @property string|null $inbox_id
 * @property string|null $handoff_request_id
 * @property int|null $handoff_version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ProblemIgnore> $ignores
 * @property-read int|null $ignores_count
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 */
#[UsePolicy(ProblemPolicy::class)]
final class Problem extends JournalModel implements RootModel
{
    use Linkable;
    use ProblemRelationApi;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'observation' => ProblemObservation::class,
            'status' => ProblemStatus::class,
            'version' => 'integer',
            'handoff_version' => 'integer',
            'since' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens the subject's occurrence. The caller has asked, under its lock, that the subject has no active one; a scan
     * that opened it at the same time makes this attempt run again.
     */
    public static function create(ProblemObservation $observation): self
    {
        $problem = new self();
        $problem->setOpening($observation);
        $problem->saveAndAssert();
        $problem->raise(new ProblemChanged($problem->id, ProblemTransitionType::New, $observation->title));

        return $problem;
    }

    // ----------[ Mutations ]----------

    /**
     * Records what the source sees now; the same fingerprint seen again changes nothing.
     */
    public function recordObservation(ProblemObservation $observation): void
    {
        if ($this->matchesObservation($observation)) {
            return;
        }

        $this->record($observation);

        $this->saveChange(ProblemTransitionType::Changed);
    }

    /**
     * Ends the occurrence as fixed or cleared; its subject may open a new one later.
     */
    public function close(ProblemStatus $status, string $reason, CarbonImmutable $now): void
    {
        $this->active_key = null;
        $this->status = $status;
        $this->closed_at = $now;
        $this->closed_reason = $reason;
        $transition = $status === ProblemStatus::Fixed ? ProblemTransitionType::Fixed : ProblemTransitionType::Cleared;
        $this->saveChange($transition);
    }

    /**
     * The owner handed the occurrence to an agent: the conversation it went to and the request that sent it; its message is
     * linked once it went out.
     */
    public function handOff(ActorReference $recipient, string $inboxId, string $requestKey): void
    {
        $this->recipient_type = $recipient->actorType();
        $this->recipient_id = $recipient->actorId();
        $this->inbox_id = $inboxId;
        $this->handoff_version = $this->version;
        $this->handoff_request_id = $requestKey;
        $this->saveChange(ProblemTransitionType::HandedOff);
    }

    // ----------[ Predicates ]----------

    public function isOpen(): bool
    {
        return $this->status === ProblemStatus::Open;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProblemResource
    {
        return ProblemResource::from($this);
    }

    /**
     * The agent the problem was handed to; none before a handoff.
     */
    public function recipient(): ActorReference|null
    {
        if (! $this->hasRecipient()) {
            return null;
        }

        return ActorReference::fromStored($this->recipient_type, $this->recipient_id);
    }

    /**
     * The conversation the problem already went to when a handoff request repeats the accepted one, by its key or by the
     * version it was sent from; none for any other request.
     */
    public function handoffInboxFor(string $requestKey, int $version): string|null
    {
        $isReplay = $this->handoff_request_id === $requestKey || $this->handoff_version === $version;

        if ($isReplay) {
            return $this->inbox_id;
        }

        return null;
    }

    /**
     * @return Option<ProblemIgnore>
     */
    public function ignoreOf(ActorReference $owner): Option
    {
        return $this->ignores()->byActor($owner)->option();
    }

    // ----------[ Relations ]----------

    /**
     * The owners' ignores of this problem, each made on the fingerprint it had then.
     *
     * @return HasMany<ProblemIgnore, $this>
     */
    public function ignores(): HasMany
    {
        return $this->hasMany(ProblemIgnore::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an action taken on a version the owner no longer sees, or on a closed occurrence.
     *
     * @throws ProblemRefused
     */
    public function assertCurrent(int $version): void
    {
        if (! $this->acceptsVersion($version)) {
            throw ProblemRefused::changed();
        }
    }

    // ----------[ Internals ]----------

    private function record(ProblemObservation $observation): void
    {
        $this->observation = $observation;
        $this->fingerprint = $observation->digest();
    }

    private function saveChange(ProblemTransitionType $transition): void
    {
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new ProblemChanged($this->id, $transition, $this->observation->title));
    }

    private function setOpening(ProblemObservation $observation): void
    {
        $this->active_key = $observation->subject->key();
        $this->record($observation);
        $this->since = $observation->since;
        $this->status = ProblemStatus::Open;
        $this->version = 1;
    }

    // ----------[ Scopes ]----------

    /**
     * The occurrences of these subjects' active keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope, ResolverNarrowing]
    protected function ofActiveKeys(Builder $query, array $keys): void
    {
        $query->whereIn('active_key', $keys);
    }

    /**
     * The occurrences oldest first, by when each began.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('since')->orderBy('id');
    }

    /**
     * The subject's active occurrence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function activeFor(Builder $query, ProblemSubject $subject): void
    {
        $query->where('active_key', $subject->key());
    }

    /**
     * The occurrences still open, waiting or being fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function active(Builder $query): void
    {
        $query->whereNotNull('active_key');
    }

    /**
     * The problems closed as cleared.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function closedAsCleared(Builder $query): void
    {
        $query->closedAs(ProblemStatus::Cleared);
    }

    /**
     * The problems closed as fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function closedAsFixed(Builder $query): void
    {
        $query->closedAs(ProblemStatus::Fixed);
    }

    /**
     * The open problems the owner hid from their view.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ignoredBy(Builder $query, ActorReference $owner): void
    {
        $query->active()->hiddenFrom($owner);
    }

    /**
     * The occurrences that ended with this status.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function closedAs(Builder $query, ProblemStatus $status): void
    {
        $query->whereNull('active_key')->where('status', $status->value);
    }

    /**
     * The open occurrences of the type, neither queued nor being fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function openOfType(Builder $query, ProblemType $type): void
    {
        $query->open()->where('active_key', 'like', "{$type->value}:%");
    }

    /**
     * The occurrences still open: neither fixed, cleared nor ignored.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function open(Builder $query): void
    {
        $query->where('status', ProblemStatus::Open->value);
    }

    /**
     * The occurrences the owner did not hide as they are now: an ignore holds only on the fingerprint it was made on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function shownTo(Builder $query, ActorReference $owner): void
    {
        $query->whereDoesntHave('ignores', fn (Builder $ignore) => $ignore->madeBy($owner)->onTheProblemsDigest());
    }

    /**
     * The occurrences the owner hid as they are now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function hiddenFrom(Builder $query, ActorReference $owner): void
    {
        $query->whereHas('ignores', fn (Builder $ignore) => $ignore->madeBy($owner)->onTheProblemsDigest());
    }

    /**
     * Matches and loads the actor's ignores, including those on older fingerprints.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withIgnoresBy(Builder $query, ActorReference $owner): void
    {
        $query->withWhereHas('ignores', static fn (Builder|HasMany $ignore) => $ignore->byActor($owner));
    }

    /**
     * The occurrences of this severity.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofSeverity(Builder $query, ProblemSeverity $severity): void
    {
        $query->where('observation->severity', $severity->value);
    }

    /**
     * The occurrences closed at or after the time, or before it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function closedSince(Builder $query, CarbonImmutable $time, bool $isBefore): void
    {
        $query->where('closed_at', $isBefore ? '<' : '>=', $time);
    }

    /**
     * The occurrences handed to this agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function handedTo(Builder $query, ActorReference $recipient): void
    {
        $query->where('recipient_type', $recipient->actorType())->where('recipient_id', $recipient->actorId());
    }

    /**
     * The occurrences handed over in this linked message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withMessage(Builder $query, RecordIdentity $message): void
    {
        $handoffs = Link::query()
            ->fromSourceType(self::linkType())
            ->toTargets([Message::linkType() => [$message]])
            ->sourceIds();

        $query->whereIn($this->getQualifiedKeyName(), $handoffs);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function selectHandoffMessage(Builder $query): void
    {
        $query->addSelect($this->qualifyColumn('*'))->selectSub($this->handoffMessage(), 'handoff_message');
    }

    /**
     * @return Builder<Link>
     */
    private function handoffMessage(): Builder
    {
        return Link::query()
            ->fromSourceType(self::linkType())
            ->toTargetType(Message::linkType())
            ->fromSourceColumn($this->getQualifiedKeyName())
            ->newestFirst()
            ->limit(1)
            ->targetIds();
    }

    /**
     * The newest occurrence first, as Open and Ignored list them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('since')->orderByDesc('id');
    }

    /**
     * The latest closed first, as Cleared and Fixed for you list them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function latestClosedFirst(Builder $query): void
    {
        $query->orderByDesc('closed_at')->orderByDesc('id');
    }

    private function matchesObservation(ProblemObservation $observation): bool
    {
        return $this->fingerprint === $observation->digest();
    }

    /**
     * @phpstan-assert-if-true !=null $this->recipient_type
     * @phpstan-assert-if-true !=null $this->recipient_id
     */
    private function hasRecipient(): bool
    {
        return $this->recipient_type !== null && $this->recipient_id !== null;
    }

    /** @phpstan-assert-if-true !=null $this->active_key */
    private function acceptsVersion(int $version): bool
    {
        return $this->active_key !== null && $this->version === $version;
    }
}
