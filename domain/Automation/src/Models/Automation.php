<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Domains\TransactionLock;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Data\SkippedTimesData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationCreated;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Events\AutomationHistoryPruned;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Events\AutomationRunStarted;
use Domain\Automation\Events\AutomationSwitched;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Concerns\Api\AutomationRelationApi;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\Timetable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something the journal does by itself: when it runs, what it does then, and the record it stands in. The root of the
 * Automation domain.
 *
 * @implements ApiRecordProvider<AutomationResource>
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $title
 * @property string $place
 * @property AutomationStatus $status
 * @property TimeTriggerData $trigger
 * @property ActionData $action
 * @property ClearableOption<string> $next_at
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $slot_at
 * @property Limit $limit
 * @property ClearableOption<string> $last_run_at
 * @property ClearableOption<string> $request_key
 * @property int $edited_version
 * @property int $history_version
 * @property-read Collection<int, AutomationRun> $runs
 * @property-read int|null $runs_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> due(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> in(\App\Engine\Records\RecordReference $place)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('automations')]
#[SequenceNumber('number')]
#[ReloadSignal(AutomationEvent::class)]
final class Automation extends RootModel implements ApiRecordProvider
{
    use AutomationRelationApi;
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * The most runs taken out of its history at once; a setting that was made much lower takes several runs to reach.
     */
    private const int PRUNED_RUNS = 1000;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AutomationStatus::On,
        'version' => 1,
        'limit' => Limit::None,
        'edited_version' => 1,
        'history_version' => 0,
    ];

    /** @var list<string> */
    protected $hidden = ['request_key'];

    /**
     * {@inheritDoc}
     *
     * @column trigger \Domain\Automation\Data\TimeTriggerData
     * @column action \Domain\Automation\Data\ActionData
     * @column next_at \App\Engine\Options\ClearableOption<string>
     * @column slot_at \App\Engine\Options\ClearableOption<string>
     * @column last_run_at \App\Engine\Options\ClearableOption<string>
     * @column request_key \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => AutomationStatus::class,
            'trigger' => TimeTriggerData::class,
            'action' => ActionData::class,
            'next_at' => ClearableOption::class,
            'slot_at' => ClearableOption::class,
            'limit' => Limit::class,
            'last_run_at' => ClearableOption::class,
            'request_key' => ClearableOption::class,
            'version' => 'integer',
            'edited_version' => 'integer',
            'history_version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new automation with the next automation number, on at once.
     */
    public static function create(Actor $actor, ActionData $action, CreateAutomationData $data): self
    {
        foreach ($data->requestKey as $key) {
            $actorId = $actor->actorId();
            $lock = "automation-create:{$actorId}:{$data->place}:{$key}";
            TransactionLock::named(self::query()->getConnection(), $lock)->acquire();

            $stored = self::query()->forActorId($actorId)
                ->where('place', $data->place)
                ->where('request_key', $key)
                ->option();

            foreach ($stored as $existing) {
                return $existing;
            }
        }

        $automation = new self();

        $automation->setActor($actor);

        $automation->fillFromData($data);

        $automation->action = $action;

        $automation->turnOn();

        $automation->save();

        $automation->raise(new AutomationCreated($automation->id, $automation->place));

        return $automation;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes over what the form sends, from the version it was opened on. The same action stays for the same person, and
     * another one is for who chose it. One that is off stays off, and one that waits for a time that did not change keeps
     * waiting for it; any other runs again at its new time.
     */
    public function updateWith(ActionData $action, UpdateAutomationData $data): void
    {
        $this->assertVersion($data->version);

        $keepsTime = $this->waitsForTimeOf($data->trigger);

        if (! $keepsTime) {
            $this->skipMissedTimes();
        }

        $this->fillFromData($data);

        $this->action = $action->inPlaceOf($this->action);

        if ($this->hasUsedOnce()) {
            $this->clearTimes();

            if ($this->status->is(AutomationStatus::On)) {
                $this->status = AutomationStatus::Done;
            }
        } elseif ($keepsTime) {
            $this->waitFor($this->slot(), CarbonImmutable::now());
        } elseif ($this->status->isNot(AutomationStatus::Off)) {
            $this->turnOn();
        }

        $this->edited_version = $this->version + 1;
        $this->saveNextVersion();

        $this->raise(new AutomationUpdated($this->id, $this->place));
    }

    /**
     * Switches the automation on, to run at its next time, or off, from the version its switch was shown for. A run
     * that did not do its work yet does nothing any more, and times that were missed before are skipped.
     */
    public function switchWith(SwitchAutomationData $data): void
    {
        $this->assertVersion($data->version);

        $this->skipMissedTimes();

        if ($data->isOn) {
            $this->turnOn();
        } else {
            $this->status = AutomationStatus::Off;

            $this->clearTimes();
        }

        $this->saveNextVersion();

        $this->raise(new AutomationSwitched($this->id, $this->place, $this->status));
    }

    /**
     * The run for the occurrence, after which it waits for its next time and the ones before are skipped. None when the
     * automation changed since the occurrence was picked, handled it before, or has a run that is not done yet.
     *
     * @param  OccurrenceData  $occurrence
     * @param  CarbonImmutable  $nextStart  when a next time that was missed too may run
     * @return Option<AutomationRun>
     */
    public function admit(OccurrenceData $occurrence, CarbonImmutable $nextStart): Option
    {
        if (! $this->mayRunFor($occurrence)) {
            return None::create();
        }

        $this->skipTimesBefore($occurrence->scheduledAt);

        $this->last_run_at = now('UTC');

        $this->clearTimes();

        if ($this->limit->isNot(Limit::Once)) {
            foreach ($this->timetable()->firstAfter($occurrence->scheduledAt) as $next) {
                $this->waitFor($next, $nextStart);
            }
        }

        $this->save();

        return new Some($this->start($occurrence));
    }

    /**
     * The run a user asked for, which counts for the limit and leaves the times it waits for as they are. The same
     * request gives the same run; another is refused while a run is not done, or its limit does not let it run yet.
     *
     * @param  string  $requestKey
     * @param  Option<int>  $version
     * @return AutomationRun
     */
    public function runNow(string $requestKey, Option $version = new None()): AutomationRun
    {
        $occurrence = OccurrenceData::ofRequest($requestKey, $this->version);

        foreach ($this->runs()->forOccurrence($occurrence->key)->get() as $run) {
            return $run;
        }

        foreach ($version as $expected) {
            $this->assertVersion($expected);
        }

        if (str_starts_with($requestKey, 'after:') && $requestKey !== $this->runNowKey()) {
            throw AutomationRefused::changedMeanwhile($this->title);
        }

        $this->assertNothingRuns();
        $this->assertWithinLimit();

        $this->last_run_at = now('UTC');

        if ($this->limit->is(Limit::Once)) {
            $this->clearTimes();
        }

        foreach ($this->next_at as $next) {
            $this->next_at = $this->startWithinLimit(CarbonImmutable::parse($next));
        }

        $this->save();

        return $this->start($occurrence);
    }

    /**
     * Has a failed run do its work after all; nothing for one that did not fail. An automation that needs someone for
     * this very run is on again.
     */
    public function tryAgain(AutomationRun $run): void
    {
        if ($run->status->isNot(RunStatus::Failed)) {
            return;
        }

        if (! $this->canTryAgain($run)) {
            throw AutomationRefused::changedMeanwhile($this->title);
        }

        $this->assertNothingRuns();

        if ($this->needsSomeoneFor($run)) {
            $this->status = AutomationStatus::On;

            $this->saveNextVersion();
        }

        $run->waitAgain($this->version);
        $this->advanceHistory();

        $this->raise(new AutomationRunStarted($this->id, $this->place, $run->id));
    }

    /**
     * Deletes the runs that ended beyond so many of the newest ones.
     */
    public function keepNewestRuns(int $kept): void
    {
        $oldIds = $this->runs()->ended()->latest('id')->offset($kept)->limit(self::PRUNED_RUNS)
            ->pluck('id')->map(strval(...));

        if ($oldIds->isEmpty()) {
            return;
        }

        $this->runs()->whereKey($oldIds)->delete();
        $this->advanceHistory();
        $removed = array_values($oldIds->all());
        $this->raise(new AutomationHistoryPruned($this->id, $this->place, $removed));
    }

    /**
     * Ends the run with the receipt of its work, after which an automation that is on without a next time is done.
     */
    public function complete(AutomationRun $run, OutcomeData $outcome): void
    {
        $run->succeed($outcome);

        if ($this->status->is(AutomationStatus::On) && $this->slot_at->isEmpty()) {
            $this->settle($run, AutomationStatus::Done);

            return;
        }

        $this->raiseEndOf($run);
    }

    /**
     * Ends the run as failed, after which the automation needs someone to look at it, unless it is off.
     */
    public function fail(AutomationRun $run, FailureData $failure): void
    {
        $run->fail($failure);

        if ($this->stillAsksFor($run) && $this->status->isNot(AutomationStatus::Off)) {
            $this->settle($run, AutomationStatus::NeedsYou);

            return;
        }

        $this->raiseEndOf($run);
    }

    /**
     * Ends a run the automation no longer asks for.
     */
    public function cancel(AutomationRun $run): void
    {
        $run->cancel();

        $this->raiseEndOf($run);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new AutomationDeleted($this->id, $this->place));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * Every time it ran or is about to.
     *
     * @return HasMany<AutomationRun, $this>
     */
    public function runs(): HasMany
    {
        return $this->hasMany(AutomationRun::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the automation is still as it was when the run started.
     */
    public function stillAsksFor(AutomationRun $run): bool
    {
        return $this->version === $run->version;
    }

    /**
     * Whether this failed run belongs to the current definition.
     */
    public function canTryAgain(AutomationRun $run): bool
    {
        return $run->status->is(RunStatus::Failed) && $run->version >= $this->edited_version;
    }

    /**
     * Whether the one allowed admission has been used.
     */
    public function hasUsedOnce(): bool
    {
        return $this->limit->is(Limit::Once) && $this->last_run_at->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * The time it is to run for now, as it is picked from the times that came: the last one, or the first of at most so
     * many when every one that was missed still runs.
     */
    public function pickedTime(int $mostMissed): OccurrenceData
    {
        $came = $this->timesThatCame();
        $kept = $this->trigger->repeat->missedTimes->is(CatchUp::OnlyLast) ? 1 : $mostMissed;
        $time = Option::fromArraysValue($came, max(0, count($came) - $kept))->getOrElse($this->slot());

        return OccurrenceData::ofTime($time, $this->version);
    }

    /**
     * The record the automation stands in.
     */
    public function placeReference(): RecordReference
    {
        return RecordReference::fromText($this->place);
    }

    /**
     * The request key shared by duplicate submissions of the currently offered Run now action.
     */
    public function runNowKey(): string
    {
        $newest = $this->runs()->latest('id')->value('id') ?? 'none';

        return "after:{$this->version}:{$newest}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AutomationResource
    {
        return AutomationResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change made on another version of the automation than it has now.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw AutomationRefused::changedMeanwhile($this->title);
        }
    }

    /**
     * Refuses a run while another one is not done yet.
     */
    private function assertNothingRuns(): void
    {
        if ($this->runs()->waiting()->exists()) {
            throw AutomationRefused::stillRunning();
        }
    }

    /**
     * Refuses a run before the cooldown ends or after the one allowed admission.
     */
    private function assertWithinLimit(): void
    {
        if ($this->hasUsedOnce()) {
            throw AutomationRefused::usedOnce();
        }

        foreach ($this->startsAgainAt()->filter(static fn (CarbonImmutable $time): bool => $time->isFuture()) as $time) {
            throw AutomationRefused::limitReached($time->setTimezone($this->trigger->timezone));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Makes the automation run at the next time of its trigger; refused when none is ahead, or no clock shows the one
     * it has.
     */
    private function turnOn(): void
    {
        if ($this->hasUsedOnce()) {
            throw AutomationRefused::usedOnce();
        }

        if (! $this->trigger->isRepeating() && ! $this->trigger->isOnClock()) {
            throw AutomationRefused::timeSkipped($this->trigger->timezone);
        }

        $next = $this->timetable()->firstAfter(now())->getOrThrow(AutomationRefused::timePassed());

        $this->status = AutomationStatus::On;

        $this->waitFor($next, $next);
    }

    /**
     * Waits for the time; one that was missed too waits until it may start, and both for the limit.
     */
    private function waitFor(CarbonImmutable $time, CarbonImmutable $catchUpAt): void
    {
        $start = $time->isFuture() ? $time : $catchUpAt;

        $this->slot_at = $time;
        $this->next_at = $this->startWithinLimit($start);
    }

    /**
     * The time, or the first later one its limit allows.
     */
    private function startWithinLimit(CarbonImmutable $time): CarbonImmutable
    {
        return $this->startsAgainAt()
            ->map(static fn (CarbonImmutable $again): CarbonImmutable => $again->max($time))
            ->getOrElse($time);
    }

    /**
     * When its limit lets it run again after its last run; none when that is at any time.
     *
     * @return Option<CarbonImmutable>
     */
    private function startsAgainAt(): Option
    {
        return $this->last_run_at
            ->map(CarbonImmutable::parse(...))
            ->flatMap($this->limit->nextStartAfter(...));
    }

    /**
     * The new run for the occurrence.
     */
    private function start(OccurrenceData $occurrence): AutomationRun
    {
        $run = AutomationRun::create($this, $occurrence);
        $this->advanceHistory();

        $this->raise(new AutomationRunStarted($this->id, $this->place, $run->id));

        return $run;
    }

    /**
     * Whether the run is the failure that made the automation need someone: the newest one.
     */
    private function needsSomeoneFor(AutomationRun $run): bool
    {
        return $this->status->is(AutomationStatus::NeedsYou)
            && $this->runs()->failed()->latest('id')->value('id') === $run->id;
    }

    /**
     * Leaves the automation without a time to run at.
     */
    private function clearTimes(): void
    {
        $this->slot_at->clear();
        $this->next_at->clear();
    }

    /**
     * Records every time that came and did not run as skipped.
     */
    private function skipMissedTimes(): void
    {
        if ($this->slot_at->isDefined()) {
            $this->skip($this->timesThatCame());
        }
    }

    /**
     * Records the times it has not handled before the one that runs now as skipped.
     */
    private function skipTimesBefore(CarbonImmutable $time): void
    {
        $before = $time->subSecond();

        $this->skip($this->timetable()->between($this->slot(), $before));
    }

    /**
     * Records the times as skipped, in one row; nothing for no times.
     *
     * @param  list<CarbonImmutable>  $times
     */
    private function skip(array $times): void
    {
        if ($times !== []) {
            AutomationRun::skip($this, SkippedTimesData::ofTimes($times));
            $this->advanceHistory();
        }
    }

    /**
     * The times it has not handled that came, the first one first.
     *
     * @return list<CarbonImmutable>
     */
    private function timesThatCame(): array
    {
        return $this->timetable()->between($this->slot(), now());
    }

    /**
     * The first time it has not handled; only for an automation that waits for one.
     */
    private function slot(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->slot_at->get());
    }

    /**
     * Every time its trigger stands for.
     */
    private function timetable(): Timetable
    {
        return new Timetable($this->trigger);
    }

    /**
     * Whether the automation is on and waits for a time of the same trigger.
     */
    private function waitsForTimeOf(TimeTriggerData $trigger): bool
    {
        return $this->status->is(AutomationStatus::On)
            && $this->slot_at->isDefined()
            && $this->trigger->isSameAs($trigger);
    }

    /**
     * Takes the status the end of the run leaves it in.
     */
    private function settle(AutomationRun $run, AutomationStatus $status): void
    {
        $this->status = $status;

        $this->saveNextVersion();

        $this->raiseEndOf($run);
    }

    /**
     * Raises that the run ended.
     */
    private function raiseEndOf(AutomationRun $run): void
    {
        $this->advanceHistory();
        $this->raise(new AutomationRunEnded($this->id, $this->place, $run->id, $run->status));
    }

    /**
     * Changes the stamp of the history visible in the chat card.
     */
    private function advanceHistory(): void
    {
        $this->history_version++;
        $this->save();
    }

    /**
     * Saves the automation as its next version.
     */
    private function saveNextVersion(): void
    {
        $this->version++;

        $this->save();
    }

    /**
     * Whether the automation is still as the occurrence was picked from it, did not handle it yet, has no run that is
     * not done, and may run again by its limit.
     */
    private function mayRunFor(OccurrenceData $occurrence): bool
    {
        return $this->status->is(AutomationStatus::On)
            && $this->version === $occurrence->version
            && ! $this->hasUsedOnce()
            && $this->isAhead($occurrence)
            && $this->startsAgainAt()->filter(static fn (CarbonImmutable $time): bool => $time->isFuture())->isEmpty()
            && $this->runs()->waiting()->doesntExist();
    }

    /**
     * Whether the occurrence is one the automation has not handled yet.
     */
    private function isAhead(OccurrenceData $occurrence): bool
    {
        return $this->slot_at->isDefined() && $occurrence->scheduledAt->greaterThanOrEqualTo($this->slot());
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the automations that stand in the record.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $place
     */
    #[Scope]
    protected function in(Builder $query, RecordReference $place): void
    {
        $query->where('place', $place->toText());
    }

    /**
     * Keeps the automations that are on and whose time has come.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function due(Builder $query, CarbonInterface $time): void
    {
        $query->where('status', AutomationStatus::On)->where('next_at', '<=', $time);
    }
}
