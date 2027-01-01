<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Data\ChainData;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use App\Engine\Triggers\SpokenWords;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CheckResultData;
use Domain\Automation\Data\CheckStateData;
use Domain\Automation\Data\CheckTriggerData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\EventTriggerData;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Data\SkippedTimesData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\TriggerData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Dto\BoundedCheck;
use Domain\Automation\Dto\DraftedAutomation;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\CatchUp;
use Domain\Automation\Enums\CheckStatus;
use Domain\Automation\Enums\Limit;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Events\AutomationCheckFinished;
use Domain\Automation\Events\AutomationCheckReserved;
use Domain\Automation\Events\AutomationCreated;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Events\AutomationHistoryPruned;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Events\AutomationSwitched;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Concerns\Api\AutomationRelationApi;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationObserver;
use Domain\Automation\Support\EditorAccess;
use Domain\Automation\Support\Reach;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\RunWaiterReader;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Support\Timetable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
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
 * @property TriggerData $trigger
 * @property ActionData $action
 * @property ClearableOption<string> $next_at
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $slot_at
 * @property Limit $limit
 * @property ClearableOption<string> $last_run_at
 * @property int $edited_version
 * @property int $history_version
 * @property ClearableOption<string> $request_key
 * @property ClearableOption<string> $said_word
 * @property ClearableOption<string> $said_actor_id
 * @property ReachDecision $decision
 * @property ClearableOption<string> $editor_actor_id
 * @property ClearableOption<string> $approver_actor_id
 * @property ClearableOption<string> $said_place
 * @property ClearableOption<string> $destination
 * @property ClearableOption<string> $event_key
 * @property ClearableOption<string> $check_at
 * @property ClearableOption<string> $check_attempt
 * @property ClearableOption<CheckStateData> $check_state
 * @property ClearableOption<string> $set_from
 * @property array<string, array<string, mixed>> $integrations
 * @property bool $check_started
 * @property ClearableOption<string> $approved_at
 * @property bool $is_off_by_user
 * @property list<string> $work_subjects
 * @property-read Collection<int, AutomationRun> $runs
 * @property-read int|null $runs_count
 * @property-read Collection<int, AutomationRun> $runsWaiting
 * @property-read int|null $runs_waiting_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> behindRuns(list<string> $runIds)
 * @method static \App\Engine\Domains\ModelQuery<static> containingDefinition(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> due(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> heldBack()
 * @method static \App\Engine\Domains\ModelQuery<static> in(\App\Engine\Records\RecordReference $place)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> offered()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> reachingThrough(string $place)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForAnyEvent()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForAnyWords()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForEvent(string $place, string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForMoments(list<string> $places, list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForSpeaker(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingForWords(string $place, list<string> $words, string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> waitingOnRun(string $runId, int $version)
 * @method static \App\Engine\Domains\ModelQuery<static> withNumber(int $number)
 *
 * @mixin \Eloquent
 */
#[Table('automations')]
#[SequenceNumber('number')]
#[ReloadSignal(AutomationEvent::class)]
#[ObservedBy(AutomationObserver::class)]
final class Automation extends RootModel implements ApiRecordProvider
{
    use AutomationRelationApi;
    use BelongsToOneActor;
    use MatchesNumber;

    /**
     * The most runs taken out of its history at once; a setting that was made much lower takes several runs to reach.
     */
    private const int PRUNED_RUN_LIMIT = 1000;

    /**
     * What the request key of a press on Run now starts with.
     */
    private const string RUN_NOW = 'after:';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'work_subjects' => '[]',
        'status' => AutomationStatus::On,
        'version' => 1,
        'limit' => Limit::None,
        'edited_version' => 1,
        'history_version' => 0,
        'decision' => ReachDecision::None,
        'is_off_by_user' => false,
        'integrations' => '{}',
        'check_started' => false,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'work_subjects',
        'request_key',
        'decision',
        'editor_actor_id',
        'approver_actor_id',
        'said_place',
        'destination',
        'set_from',
        'check_at',
        'check_attempt',
        'check_started',
        'check_state',
        'said_actor_id',
        'said_word',
        'event_key',
    ];

    /**
     * {@inheritDoc}
     *
     * @column trigger \Domain\Automation\Data\TriggerData
     * @column action \Domain\Automation\Data\ActionData
     * @column next_at \App\Engine\Options\ClearableOption<string>
     * @column said_word \App\Engine\Options\ClearableOption<string>
     * @column said_actor_id \App\Engine\Options\ClearableOption<string>
     * @column event_key \App\Engine\Options\ClearableOption<string>
     * @column slot_at \App\Engine\Options\ClearableOption<string>
     * @column last_run_at \App\Engine\Options\ClearableOption<string>
     * @column request_key \App\Engine\Options\ClearableOption<string>
     * @column editor_actor_id \App\Engine\Options\ClearableOption<string>
     * @column approved_at \App\Engine\Options\ClearableOption<string>
     * @column approver_actor_id \App\Engine\Options\ClearableOption<string>
     * @column said_place \App\Engine\Options\ClearableOption<string>
     * @column destination \App\Engine\Options\ClearableOption<string>
     * @column set_from \App\Engine\Options\ClearableOption<string>
     * @column check_at \App\Engine\Options\ClearableOption<string>
     * @column check_attempt \App\Engine\Options\ClearableOption<string>
     * @column check_state \App\Engine\Options\ClearableOption<\Domain\Automation\Data\CheckStateData>
     * @column integrations array<string, array<string, mixed>>
     * @column work_subjects list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'work_subjects' => 'array',
            'status' => AutomationStatus::class,
            'trigger' => TriggerData::class,
            'action' => ActionData::class,
            'next_at' => ClearableOption::class,
            'said_word' => ClearableOption::class,
            'said_actor_id' => ClearableOption::class,
            'event_key' => ClearableOption::class,
            'slot_at' => ClearableOption::class,
            'limit' => Limit::class,
            'last_run_at' => ClearableOption::class,
            'request_key' => ClearableOption::class,
            'version' => 'integer',
            'edited_version' => 'integer',
            'history_version' => 'integer',
            'decision' => ReachDecision::class,
            'editor_actor_id' => ClearableOption::class,
            'approver_actor_id' => ClearableOption::class,
            'approved_at' => ClearableOption::class,
            'said_place' => ClearableOption::class,
            'destination' => ClearableOption::class,
            'set_from' => ClearableOption::class,
            'check_at' => ClearableOption::class,
            'check_attempt' => ClearableOption::class,
            'check_started' => 'boolean',
            'is_off_by_user' => 'boolean',
            'check_state' => ClearableOption::asCast(CheckStateData::class),
            'integrations' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new automation with the next automation number, on at once.
     */
    public static function create(
        Actor $actor,
        ActionData $action,
        CreateAutomationData $data,
        EditorAccess $access,
        ServiceUseBag $services = new ServiceUseBag(),
    ): self {
        foreach ($data->requestKey as $key) {
            $actorId = $actor->actorId();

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
        $automation->integrations = $services->uses;

        $access->assertMayCreate($actor, $automation->homeReference());

        $automation->indexTrigger();

        $automation->keepReach($actor, $access);

        if ($automation->decision->permitsWork()) {
            $automation->turnOn();
        }

        $automation->save();

        $automation->raise(new AutomationCreated($automation->id, $automation->place));

        return $automation;
    }

    /**
     * A hidden automation of who made the draft, to try the draft with; it runs only by hand.
     */
    public static function forDraft(Actor $maker): self
    {
        $automation = new self();

        $automation->setActor($maker);

        $automation->status = AutomationStatus::Trial;

        return $automation;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the chats the turn of an agent counted for as it wrote the automation, beside those kept before.
     *
     * @param  list<string>  $subjects
     */
    public function keepWork(array $subjects): void
    {
        $kept = array_values(array_unique([...$this->work_subjects, ...$subjects]));

        if ($kept === $this->work_subjects) {
            return;
        }

        $this->work_subjects = $kept;

        $this->save();
    }

    /**
     * Takes over the draft it is tried with, as if it never ran before. It is approved at once when who pressed is the
     * one to approve it.
     */
    public function takeDraft(DraftedAutomation $drafted, EditorAccess $access): void
    {
        $this->assertNothingRuns();

        $this->fillFromData($drafted->data);

        $this->action = $drafted->action;
        $this->set_from = $drafted->setFrom;
        $this->integrations = $drafted->services->uses;

        $this->last_run_at->clear();
        $this->check_state->clear();

        $this->indexTrigger();
        $this->clearTimes();
        $this->keepReach($drafted->editor, $access);

        $this->status = AutomationStatus::Trial;

        if ($access->mayApprove($drafted->presser, $this)) {
            $this->approveAs($drafted->presser);
        }

        $this->edited_version = $this->version + 1;

        $this->saveNextVersion();
    }

    /**
     * Turns on what was a draft until now, or has it wait for the one who is to approve it.
     */
    public function leaveDraft(): void
    {
        $this->last_run_at->clear();

        if ($this->decision->permitsWork()) {
            $this->turnOn();
        } else {
            $this->status = AutomationStatus::NeedsYou;
        }

        $this->saveNextVersion();

        $this->raise(new AutomationCreated($this->id, $this->place));
    }

    /**
     * Takes over what the form sends, from the version it was opened on. The same action stays for the same person, and
     * another one is for who chose it. One that is off stays off, and one that waits for a time that did not change keeps
     * waiting for it; any other runs again at its new time.
     */
    public function updateWith(
        Actor $editor,
        ActionData $action,
        UpdateAutomationData $data,
        EditorAccess $access,
        ServiceUseBag $services,
    ): void {
        $this->assertVersion($data->version);

        $kept = $action->replacing($this->action);

        $changed = $this->trigger->toArray() !== $data->trigger->toArray()
            || $this->limit !== $data->limit
            || ! $this->action->isSameAs($kept)
            || ! $this->services()->equals($services)
            || $this->isNewlySetFromElsewhere($editor, $access);

        $keepsTime = $this->waitsForTimeOf($data->trigger);
        $before = $this->trigger->check();
        $after = $data->trigger->check();

        $same = $before->filter(self::isRunBy(?, $after));

        if ($same->isEmpty()) {
            $this->check_state->clear();
        }

        if (! $keepsTime) {
            $this->skipMissedTimes();
        }

        $this->fillFromData($data);

        $this->action = $kept;
        $this->integrations = $services->uses;

        $this->indexTrigger();

        if ($changed) {
            $this->keepReach($editor, $access);
        }

        if ($changed && $access->mayApprove($editor, $this)) {
            $this->approveAs($editor);
        }

        $this->scheduleAfterChange($keepsTime);

        $this->edited_version = $this->version + 1;

        $this->saveNextVersion();

        $this->raise(new AutomationUpdated($this->id, $this->place));
    }

    /**
     * Switches the automation on, to run at its next time, or off, from the version its switch was shown for. A run
     * that did not do its work yet does nothing any more, and times that were missed before are skipped.
     */
    public function switchWith(Actor $editor, SwitchAutomationData $data, EditorAccess $access): void
    {
        $this->assertVersion($data->version);

        $isAgent = $access->isAgent($editor);

        if ($data->isOn && $isAgent) {
            $this->assertNotOffByUser();
        }

        $this->skipMissedTimes();

        if ($data->isOn) {
            $this->assertDecisionAllowsWork();

            $this->turnOn();
        } elseif (! $this->awaitsDecision()) {
            $this->status = AutomationStatus::Off;
            $this->is_off_by_user = $this->is_off_by_user || ! $isAgent;

            $this->clearTimes();

            $this->scheduleCheck();
        }

        $this->saveNextVersion();

        $this->raise(new AutomationSwitched($this->id, $this->place, $this->status));
    }

    /**
     * Applies a decision to the version shown to the responsible user.
     */
    public function decideReach(Actor $actor, int $version, bool $approved): void
    {
        $this->assertVersion($version);

        if ($approved) {
            $this->approveAs($actor);

            $this->turnOn();
        } else {
            $this->decision = ReachDecision::Declined;
            $this->status = AutomationStatus::Off;
        }

        $this->saveNextVersion();

        $this->raise(new AutomationUpdated($this->id, $this->place));
    }

    /**
     * Removes the current permission when one of the places is lost.
     */
    public function lostReach(bool $needsDecision = false): void
    {
        if ($this->decision->is(ReachDecision::Approved) || $needsDecision) {
            $this->decision = ReachDecision::Pending;

            $this->approver_actor_id->clear();
            $this->approved_at->clear();
        }

        if ($this->status->isNot(AutomationStatus::Trial)) {
            $this->status = AutomationStatus::NeedsYou;
        }

        $this->clearTimes();
        $this->scheduleCheck();
        $this->saveNextVersion();
        $this->raise(new AutomationUpdated($this->id, $this->place));
    }

    /**
     * Admits a new occurrence unless the rule changed, already handled it or would continue a stopped chain.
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

        foreach ($this->reasonToEnd($occurrence->chain) as $reason) {
            $this->endChain($occurrence, $reason);

            return None::create();
        }

        if ($this->wasLimitedAtEvent($occurrence)) {
            $this->raiseEndOf(AutomationRun::skipOccurrence($this, $occurrence));

            return None::create();
        }

        if (! $occurrence->manualCheck || $this->limit->is(Limit::Once)) {
            $this->last_run_at = now('UTC');
        }

        if ($occurrence->cause->is(RunCause::Time)) {
            $this->advanceAfter($occurrence->scheduledAt, $nextStart);
        }

        return new Some($this->start($occurrence));
    }

    /**
     * The run the caller starts by hand, or an earlier one of the same request; refused for who may not start it.
     *
     * @param  Actor  $caller
     * @param  ReachAccess  $access
     * @param  string  $requestKey
     * @param  Option<int>  $version
     * @param  Option<ChainData>  $chain
     * @return AutomationRun
     */
    public function runByHand(
        Actor $caller,
        ReachAccess $access,
        string $requestKey,
        Option $version = new None(),
        Option $chain = new None(),
    ): AutomationRun {
        $access->assertMayRunByHand($caller, $this);

        return $this->runNow($requestKey, $version, $chain);
    }

    /**
     * The run a user requested, which counts for the limit and leaves the times it waits for as they are. The same
     * request gives the same run; another is refused while a run is not done, or its limit does not let it run yet.
     *
     * @param  string  $requestKey
     * @param  Option<int>  $version
     * @param  Option<ChainData>  $chain
     * @return AutomationRun
     */
    public function runNow(string $requestKey, Option $version = new None(), Option $chain = new None()): AutomationRun
    {
        $this->assertDecisionAllowsWork();

        $this->assertIsNoCheck();

        $occurrence = OccurrenceData::ofRequest($requestKey, $this->version, $chain);

        foreach ($this->runs()->forOccurrence($occurrence->key)->get() as $run) {
            return $run;
        }

        foreach ($version as $expected) {
            $this->assertVersion($expected);
        }

        $this->assertOffered($requestKey);

        foreach ($this->reasonToEnd($chain) as $reason) {
            return $this->endChain($occurrence, $reason);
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

        return $this->start($occurrence);
    }

    /**
     * Counts the reservation from now, as the job of the attempt begins; the time it stood in the line is no time of the
     * check. Nothing changes once the attempt began.
     */
    public function beginCheck(): bool
    {
        if ($this->check_attempt->isEmpty() || $this->check_started) {
            return false;
        }

        $this->check_started = true;

        $this->reserveCheck();

        return true;
    }

    /**
     * Records the result and admits the action once on the transition into failure; a check run by hand admits it at
     * every failure. One that opens on a pass admits it when the command passes.
     *
     * @param  CheckResultData  $result
     * @param  string  $attempt
     * @param  int  $version
     * @param  bool  $manual
     * @param  bool  $opensOnPass
     * @return Option<AutomationRun>
     */
    public function finishCheck(
        CheckResultData $result,
        string $attempt,
        int $version,
        bool $manual,
        bool $opensOnPass = false,
    ): Option {
        if ($this->check_attempt->select($attempt)->isEmpty()) {
            return new None();
        }

        $this->check_attempt->clear();

        $finished = $opensOnPass ? $result->withoutOutput() : $result;

        $hadFailed = $this->check_state->map(static fn (CheckStateData $state): bool => $state->wasFailing)
            ->getOrElse(false);

        $now = CarbonImmutable::now();
        $waiting = $finished->status->isUnfinished();
        $failed = $finished->status->isFailure();

        $isCurrent = $this->edited_version === $version;

        if ($isCurrent) {
            $this->check_state = $this->checkStateAfter($finished, $now);
        }

        $this->scheduleCheck($waiting && $isCurrent);
        $this->save();
        $this->raise(new AutomationCheckFinished($this->id, $this->place));

        $isNews = $opensOnPass
            ? $finished->status === CheckStatus::Passing
            : $failed && (! $hadFailed || $manual);

        if (! $isCurrent || ! $isNews) {
            return new None();
        }

        $occurrence = OccurrenceData::from([
            'key' => "check:{$attempt}",
            'scheduledAt' => $now,
            'version' => $this->version,
            'cause' => RunCause::Check,
            'subject' => $this->trigger->check()->map(static fn (CheckTriggerData $check): string => $check->target),
            'checkOutput' => $finished->report(),
            'manualCheck' => $manual,
        ]);

        return $this->admit($occurrence, $now);
    }

    /**
     * Has a failed run do its work after all; nothing for one that did not fail. An automation that needs someone for
     * this very run is on again.
     */
    public function tryAgain(AutomationRun $run): void
    {
        $this->assertDecisionAllowsWork();

        if ($run->status->isNot(RunStatus::Failed)) {
            return;
        }

        $this->assertCanTryAgain($run);
        $this->assertNothingRuns();

        if ($this->needsSomeoneFor($run)) {
            $this->status = AutomationStatus::On;

            $this->saveNextVersion();
        }

        $run->waitAgain($this->version);

        $this->advanceHistory();

        $run->raiseStarted($this);
    }

    /**
     * Deletes the runs that ended beyond so many of the newest ones.
     */
    public function keepNewestRuns(int $kept): void
    {
        $oldIds = $this->runs()->ended()->latest('id')->offset($kept)->limit(self::PRUNED_RUN_LIMIT)
            ->pluck('id')->map(strval(...));

        if ($oldIds->isEmpty()) {
            return;
        }

        $this->runs()->whereKey($oldIds)->delete();

        $this->advanceHistory();

        $runIds = $oldIds->values()->all();

        $this->raise(new AutomationHistoryPruned($this->id, $this->place, $runIds));
    }

    /**
     * Ends the run with the receipt of its work, after which an automation that is on without a next time is done. Of the
     * runs that ended it keeps so many of the newest ones.
     */
    public function complete(AutomationRun $run, OutcomeData $outcome, int $kept, RunWaiterReader $waiters): void
    {
        $run->succeed($outcome);

        $waitingActorIds = $waiters->actorIdsFor([$run->id]);

        if ($this->status->is(AutomationStatus::On) && $this->isFinishedAfterRun()) {
            $this->settle($run, AutomationStatus::Done, $waitingActorIds);
        } else {
            $this->raiseEndOf($run, $waitingActorIds);
        }

        $this->keepNewestRuns($kept);
    }

    /**
     * Ends the run as failed, after which the automation needs someone to look at it, unless it is off. Of the runs that
     * ended it keeps so many of the newest ones.
     */
    public function fail(AutomationRun $run, FailureData $failure, int $kept, RunWaiterReader $waiters): void
    {
        $run->fail($failure);

        $waitingActorIds = $waiters->actorIdsFor([$run->id]);

        if ($this->stillAsksFor($run) && $this->status->isNotOneOf(AutomationStatus::Off, AutomationStatus::Trial)) {
            $this->settle($run, AutomationStatus::NeedsYou, $waitingActorIds);
        } else {
            $this->raiseEndOf($run, $waitingActorIds);
        }

        $this->keepNewestRuns($kept);
    }

    /**
     * Ends a run the automation no longer calls for. Of the runs that ended it keeps so many of the newest ones.
     */
    public function cancel(AutomationRun $run, int $kept, RunWaiterReader $waiters): void
    {
        $run->cancel();

        $waitingActorIds = $waiters->actorIdsFor([$run->id]);

        $this->raiseEndOf($run, $waitingActorIds);

        $this->keepNewestRuns($kept);
    }

    /**
     * Removes the automation and releases the actors waiting for its runs.
     */
    public function remove(RunWaiterReader $waiters): void
    {
        $runIds = $this->runsWaiting()->pluck('id')->map(strval(...))->values()->all();
        $waitingActorIds = $waiters->actorIdsFor($runIds);

        $this->delete();

        $this->raise(new AutomationDeleted($this->id, $this->place, $waitingActorIds));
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

    /**
     * The records of runs() that waiting() keeps.
     *
     * @return HasMany<AutomationRun, $this>
     */
    public function runsWaiting(): HasMany
    {
        return $this->runs()->waiting();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the automation is still as it was when the run started.
     */
    public function stillAsksFor(AutomationRun $run): bool
    {
        return $this->decision->permitsWork() && $this->version === $run->version;
    }

    /**
     * Whether this failed run belongs to the current definition.
     */
    public function canTryAgain(AutomationRun $run): bool
    {
        return $this->decision->permitsWork()
            && $run->status->is(RunStatus::Failed)
            && $run->version >= $this->edited_version;
    }

    /**
     * Whether the responsible user can answer the request.
     */
    public function awaitsDecision(): bool
    {
        return $this->decision->is(ReachDecision::Pending);
    }

    /**
     * Whether it is only the hidden automation a draft is tried with.
     */
    public function isTrial(): bool
    {
        return $this->status->is(AutomationStatus::Trial);
    }

    /**
     * Whether an agent set it while it worked in another chat, which leaves its user responsible for it.
     */
    public function isSetFromElsewhere(): bool
    {
        return $this->set_from->isDefined();
    }

    /**
     * Whether the one allowed admission has been used.
     */
    public function hasUsedOnce(): bool
    {
        return $this->limit->is(Limit::Once) && $this->last_run_at->isDefined();
    }

    /**
     * Whether it may do its work, so it waits for no approval.
     */
    public function permitsWork(): bool
    {
        return $this->decision->permitsWork();
    }

    /**
     * Whether what happened is what the automation waits for, and happened after it was made.
     */
    public function hears(EventRouteData $route, SpokenWords $body): bool
    {
        $said = $this->trigger->said()->filter(static fn (SaidTriggerData $said): bool => $said->isIn($route, $body));

        return $said->isDefined() && $route->happenedAt->greaterThanOrEqualTo($this->created_at);
    }

    // ----------[ Getters ]----------

    /**
     * Reserves a check the caller starts by hand on the version it saw; refused for who may not start it.
     *
     * @param  Actor  $caller
     * @param  ReachAccess  $access
     * @param  int  $version
     * @return Option<string>
     */
    public function startCheckByHand(Actor $caller, ReachAccess $access, int $version): Option
    {
        $this->assertVersion($version);
        $access->assertMayRunByHand($caller, $this);

        return $this->startCheck(manual: true);
    }

    /**
     * Reserves a check request, unless one is already running. A lost worker's reservation can expire.
     *
     * @param  bool  $manual
     * @return Option<string>
     */
    public function startCheck(bool $manual): Option
    {
        if (! $this->canStartCheck($manual)) {
            return new None();
        }

        $id = (string) Str::ulid();

        $this->check_attempt = $id;
        $this->check_started = false;

        $this->reserveCheck();

        return new Some($id);
    }

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<static>
     */
    #[Override]
    public static function offeredQuery(): ModelQuery
    {
        return self::query()->offered();
    }

    /**
     * Where the current definition reads and writes.
     */
    public function reach(ActionRegistry $actions): Reach
    {
        $chatId = $actions->chatReachedBy($this->action->key, $this->action->input);

        return Reach::of($this->trigger, $this->homeReference(), $chatId);
    }

    /**
     * The time it is to run for now, as it is picked from the times that came: the last one, or the first of at most so
     * many when every one that was missed still runs.
     */
    public function pickedTime(int $mostMissed): OccurrenceData
    {
        $came = $this->timesThatCame();
        $kept = $this->trigger->time()->get()->repeat->missedTimes->is(CatchUp::OnlyLast) ? 1 : $mostMissed;
        $time = Option::fromArraysValue($came, max(0, count($came) - $kept))->getOrElse($this->slot());

        return OccurrenceData::ofTime($time, $this->version);
    }

    /**
     * The integrations it uses, each with whether its changes wait for approval.
     */
    public function services(): ServiceUseBag
    {
        return new ServiceUseBag($this->integrations);
    }

    /**
     * The record the automation stands in.
     */
    public function homeReference(): RecordReference
    {
        return RecordReference::fromText($this->place);
    }

    /**
     * The request key shared by duplicate submissions of the currently offered Run now action.
     */
    public function runNowKey(): string
    {
        $newest = $this->runs()->latest('id')->value('id') ?? 'none';

        return self::RUN_NOW."{$this->version}:{$newest}";
    }

    /**
     * The run that was started with the request; none for a request that is new.
     *
     * @param  string  $requestKey
     * @return Option<AutomationRun>
     */
    public function runOfRequest(string $requestKey): Option
    {
        $occurrence = OccurrenceData::ofRequest($requestKey, $this->version);

        return $this->runs()->forOccurrence($occurrence->key)->option();
    }

    /**
     * When the check that runs now began; none while none runs.
     *
     * @return Option<string>
     */
    public function checkStartedAt(): Option
    {
        return $this->check_at->filter(fn (): bool => $this->check_attempt->isDefined())
            ->map(static fn (string $at): string => CarbonImmutable::parse($at)
                ->subSeconds(BoundedCheck::RESERVATION_SECONDS_LIMIT)->toIso8601String());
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
     * Refuses an automation that a user switched off.
     */
    private function assertNotOffByUser(): void
    {
        if ($this->is_off_by_user) {
            throw AutomationRefused::turnedOffByUser();
        }
    }

    /**
     * Refuses a change made on another version of the automation than it has now.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw $this->changedMeanwhile();
        }
    }

    /**
     * Refuses work until the responsible user approves this reach.
     */
    public function assertDecisionAllowsWork(): void
    {
        if (! $this->decision->permitsWork()) {
            throw AutomationRefused::decisionRequired();
        }
    }

    /**
     * Refuses a run of the work itself for a check, which only its command starts.
     */
    private function assertIsNoCheck(): void
    {
        if ($this->trigger->isCheck()) {
            throw AutomationRefused::runCheck();
        }
    }

    /**
     * Refuses a Run now that was offered before the last run or change.
     */
    private function assertOffered(string $requestKey): void
    {
        if (str_starts_with($requestKey, self::RUN_NOW) && $requestKey !== $this->runNowKey()) {
            throw $this->changedMeanwhile();
        }
    }

    /**
     * Refuses to repeat a run of a definition that changed since.
     */
    private function assertCanTryAgain(AutomationRun $run): void
    {
        if (! $this->canTryAgain($run)) {
            throw $this->changedMeanwhile();
        }
    }

    /**
     * Refuses to turn it on after the one allowed admission.
     */
    private function assertNotUsedOnce(): void
    {
        if ($this->hasUsedOnce()) {
            throw AutomationRefused::usedOnce();
        }
    }

    /**
     * Refuses a single time that no clock of its zone shows.
     */
    private function assertOnClock(TimeTriggerData $time): void
    {
        if (! $time->isRepeating() && ! $time->isOnClock()) {
            throw AutomationRefused::timeSkipped($time->timezone);
        }
    }

    /**
     * Refuses a run while another one is not done yet.
     */
    private function assertNothingRuns(): void
    {
        if ($this->exists && $this->hasRunsWaiting()) {
            throw AutomationRefused::stillRunning();
        }
    }

    /**
     * Refuses a run before the cooldown ends or after the one allowed admission.
     */
    private function assertWithinLimit(): void
    {
        $this->assertNotUsedOnce();

        foreach ($this->startsAgainAt()->filter(
            static fn (CarbonImmutable $time): bool => $time->isFuture(),
        ) as $time) {
            $zone = $this->trigger->time()->map(static fn (TimeTriggerData $trigger): string => $trigger->timezone);

            throw AutomationRefused::limitReached($time->setTimezone($zone->getOrElse('UTC')));
        }
    }

    // ----------[ Internals ]----------

    /**
     * The state of the check with the result: that of the last one goes on while the check still has to end.
     */
    private function checkStateAfter(CheckResultData $result, CarbonImmutable $moment): CheckStateData
    {
        $unrun = $this->check_state->map(static fn (CheckStateData $last): int => $last->unrunCount)->getOrElse(0);
        $ended = CheckStateData::endedAt($moment, $result, $unrun);

        if (! $result->status->isUnfinished()) {
            return $ended;
        }

        return $this->check_state
            ->map(static fn (CheckStateData $last): CheckStateData => $last->whileWaiting($result))
            ->getOrElse($ended);
    }

    /**
     * The refusal of a stale change, without the name of a definition that reaches another inbox.
     */
    private function changedMeanwhile(): AutomationRefused
    {
        $triggerReach = Reach::of($this->trigger, $this->homeReference());

        if ($triggerReach->leavesHome() || $this->destination->isDefined()) {
            return AutomationRefused::changedMeanwhile(__('automation.restricted'));
        }

        return AutomationRefused::changedMeanwhile($this->title);
    }

    /**
     * Keeps who approved the definition as it is now.
     */
    private function approveAs(Actor $actor): void
    {
        $this->approver_actor_id = $actor->actorId();
        $this->approved_at = now('UTC');
        $this->decision = ReachDecision::Approved;
    }

    /**
     * Whether its check may start now: at its time while it is on, and by hand whenever none runs or the one that runs
     * lasts too long.
     */
    private function canStartCheck(bool $manual): bool
    {
        if (! $this->decision->permitsWork() || ! $this->trigger->isCheck()) {
            return false;
        }

        $isDue = $this->check_at->map(CarbonImmutable::parse(...))
            ->filterNot(static fn (CarbonImmutable $at): bool => $at->isFuture())
            ->isDefined();

        if ($isDue) {
            return $manual || $this->status->is(AutomationStatus::On);
        }

        return $manual && $this->check_attempt->isEmpty();
    }

    /**
     * Whether an agent changes it from another chat while no user decided on it yet.
     */
    private function isNewlySetFromElsewhere(Actor $editor, EditorAccess $access): bool
    {
        return $this->decision->is(ReachDecision::None)
            && $access->otherChatOf($editor, $this->homeReference())->isDefined();
    }

    /**
     * Stores the places, and waits for approval again when the new definition needs it.
     */
    private function keepReach(Actor $editor, EditorAccess $access): void
    {
        $reach = $access->reachToSet($editor, $this->trigger, $this->action, $this->homeReference());

        $this->editor_actor_id = $editor->actorId();
        $this->said_place = $reach->source->map(static fn (RecordReference $place): string => $place->toText());
        $this->destination = $reach->destination->map(static fn (RecordReference $place): string => $place->toText());

        foreach ($access->otherChatOf($editor, $this->homeReference()) as $chat) {
            $this->set_from = $chat->toText();
        }

        $this->approver_actor_id->clear();
        $this->approved_at->clear();

        $this->decision = ReachDecision::None;

        if ($access->needsDecision($this)) {
            $this->decision = ReachDecision::Pending;
            $this->status = AutomationStatus::NeedsYou;
        }
    }

    /**
     * Makes the automation run at the next time of its trigger; refused when none is ahead, or no clock shows the one
     * it has.
     */
    private function turnOn(): void
    {
        $this->is_off_by_user = false;

        $this->assertNotUsedOnce();

        $this->status = AutomationStatus::On;

        $this->clearTimes();

        foreach ($this->trigger->time() as $time) {
            $this->setFirstTime($time);
        }

        $this->scheduleCheck();
    }

    /**
     * Takes up its times after a change: none without permission or once it ran its only time, the same one while the
     * trigger kept its time, and else the next one of what is not off.
     */
    private function scheduleAfterChange(bool $keepsTime): void
    {
        if (! $this->decision->permitsWork()) {
            $this->clearTimes();

            $this->scheduleCheck();

            return;
        }

        if ($this->hasUsedOnce()) {
            $this->clearTimes();

            if ($this->status->is(AutomationStatus::On)) {
                $this->status = AutomationStatus::Done;
            }

            return;
        }

        if ($keepsTime) {
            $this->waitFor($this->slot(), CarbonImmutable::now());

            return;
        }

        if ($this->status->isNot(AutomationStatus::Off)) {
            $this->turnOn();
        }
    }

    /**
     * Keeps the check for its attempt from now until a lost job may be replaced.
     */
    private function reserveCheck(): void
    {
        $this->check_at = CarbonImmutable::now()->addSeconds(BoundedCheck::RESERVATION_SECONDS_LIMIT);

        $this->save();

        $this->raise(new AutomationCheckReserved($this->id, $this->place));
    }

    /**
     * Schedules the next attempt when the check is enabled and no attempt owns the schedule.
     */
    private function scheduleCheck(bool $retry = false): void
    {
        if ($this->check_attempt->isDefined()) {
            return;
        }

        $this->check_at->clear();

        if ($this->status->isNot(AutomationStatus::On)) {
            return;
        }

        foreach ($this->trigger->check() as $check) {
            $minutes = $retry ? 1 : $check->everyMinutes;

            if ($minutes > 0) {
                $this->check_at = now('UTC')->addMinutes($minutes);
            }
        }
    }

    /**
     * Sets the first slot and check for a time trigger.
     */
    private function setFirstTime(TimeTriggerData $time): void
    {
        $this->assertOnClock($time);

        $next = $this->timetable()->firstAfter(now())->getOrThrow(AutomationRefused::timePassed());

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
        $this->advanceHistory();

        $run = AutomationRun::create($this, $occurrence);

        $run->raiseStarted($this);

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
     * Advances the time trigger past the occurrence, keeping the pace for missed times.
     */
    private function advanceAfter(CarbonImmutable $time, CarbonImmutable $nextStart): void
    {
        $this->skipTimesBefore($time);

        $this->clearTimes();

        if ($this->limit->isNot(Limit::Once)) {
            foreach ($this->timetable()->firstAfter($time) as $next) {
                $this->waitFor($next, $nextStart);
            }
        }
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
     * Keeps the indexed fields that match occurrences to this rule.
     */
    private function indexTrigger(): void
    {
        $said = $this->trigger->said();

        $this->said_word = $said->map(
            static fn (SaidTriggerData $said): string => $said->selectiveWord()->getOrThrow(
                AutomationRefused::nothingToSay(),
            ),
        );

        $this->said_actor_id = $said->flatMap(static fn (SaidTriggerData $trigger): Option => $trigger->actorId);
        $this->event_key = $this->trigger->event()->map(static fn (EventTriggerData $trigger): string => $trigger->key);
    }

    /**
     * Why the chain that led to an occurrence ends here: the automation took part in it, or it is as long as a chain
     * may get. None when it goes on.
     *
     * @param  Option<ChainData>  $found
     * @return Option<FailureData>
     */
    private function reasonToEnd(Option $found = new None()): Option
    {
        return $found->flatMap(fn (ChainData $cause): Option => match (true) {
            $cause->holds(RecordReference::of($this)->toText()) => new Some(FailureData::ownDoing()),
            $cause->isAtLimit() => new Some(FailureData::chainTooLong()),
            default => None::create(),
        });
    }

    /**
     * Records once for the whole chain that it ended here.
     */
    private function endChain(OccurrenceData $occurrence, FailureData $reason): AutomationRun
    {
        $end = $occurrence->asEndOf($occurrence->chain->get());

        foreach ($this->runs()->forOccurrence($end->key)->get() as $stopped) {
            return $stopped;
        }

        $stopped = AutomationRun::stop($this, $end, $reason);

        $this->raiseEndOf($stopped);

        return $stopped;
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
        return new Timetable($this->trigger->time()->get());
    }

    /**
     * Whether the automation is on and waits for a time of the same trigger.
     */
    private function waitsForTimeOf(TriggerData $trigger): bool
    {
        return $this->status->is(AutomationStatus::On)
            && $this->slot_at->isDefined()
            && $trigger->time()->filter($this->trigger->time()->get()->isSameAs(...))->isDefined();
    }

    /**
     * Takes the status the end of the run leaves it in.
     *
     * @param  AutomationRun  $run
     * @param  AutomationStatus  $status
     * @param  list<string>  $waitingActorIds
     * @return void
     */
    private function settle(AutomationRun $run, AutomationStatus $status, array $waitingActorIds): void
    {
        $this->status = $status;

        $this->saveNextVersion();

        $this->raiseEndOf($run, $waitingActorIds);
    }

    /**
     * Raises that the run ended.
     *
     * @param  AutomationRun  $run
     * @param  list<string>  $waitingActorIds
     * @return void
     */
    private function raiseEndOf(AutomationRun $run, array $waitingActorIds = []): void
    {
        $this->advanceHistory();

        $event = new AutomationRunEnded(
            $this->id,
            $this->place,
            $run->id,
            $run->status,
            $run->version,
            $run->receipt,
            $waitingActorIds,
        );

        $this->raise($event);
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
        if (! $this->decision->permitsWork() || $this->version !== $occurrence->version) {
            return false;
        }

        if ($occurrence->cause->isEvent()) {
            $admitted = $this->listensForEvents()
                || ($occurrence->manualCheck
                    && $this->status->isOneOf(AutomationStatus::Off, AutomationStatus::Trial));

            return $admitted && $this->runs()->forOccurrence($occurrence->key)->doesntExist();
        }

        return $this->status->is(AutomationStatus::On)
            && ! $this->hasUsedOnce()
            && $this->isAhead($occurrence)
            && $this->startsAgainAt()->filter(static fn (CarbonImmutable $time): bool => $time->isFuture())->isEmpty()
            && $this->runs()->waiting()->doesntExist();
    }

    /**
     * Whether an occurrence can reach the rule, including a used Once rule for its skip history.
     */
    private function listensForEvents(): bool
    {
        return $this->status->is(AutomationStatus::On)
            || ($this->status->is(AutomationStatus::Done) && $this->hasUsedOnce());
    }

    /**
     * Whether the limit was in effect when the event occurred; a check run by hand waits for no hour or day.
     */
    private function wasLimitedAtEvent(OccurrenceData $occurrence): bool
    {
        if (! $occurrence->cause->isEvent()) {
            return false;
        }

        if ($occurrence->manualCheck) {
            return $this->hasUsedOnce();
        }

        return $this->hasUsedOnce() || $this->startsAgainAt()
            ->filter(static fn (CarbonImmutable $again): bool => $again->isAfter($occurrence->scheduledAt))
            ->isDefined();
    }

    /**
     * Whether the rule spent its only run or has no scheduled slot left.
     */
    private function isFinishedAfterRun(): bool
    {
        return $this->hasUsedOnce() || ($this->trigger->time()->isDefined() && $this->slot_at->isEmpty());
    }

    /**
     * Whether the occurrence is one the automation has not handled yet.
     */
    private function isAhead(OccurrenceData $occurrence): bool
    {
        return $this->slot_at->isDefined() && $occurrence->scheduledAt->greaterThanOrEqualTo($this->slot());
    }

    /**
     * Keeps those that stand in the place and listen or send elsewhere, or were set from another chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     */
    private static function keepReachFrom(Builder $query, string $place): void
    {
        $query->where('place', $place)
            ->where(static fn (Builder $reach) => $reach->whereNotNull('destination')
                ->orWhereNotNull('said_place')
                ->orWhereNotNull('set_from'));
    }

    /**
     * Keeps those that listen in the record: the one they name, or else the one they stand in.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     * @return void
     */
    private static function keepListenersTo(Builder $query, string $place): void
    {
        $query->where('said_place', $place)
            ->orWhere(static fn (Builder $local) => $local->whereNull('said_place')->where('place', $place));
    }

    /**
     * Keeps those that are done as they ran the one time they may.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    private static function keepUsedOnce(Builder $query): void
    {
        $query->where('status', AutomationStatus::Done)->where('limit', Limit::Once)->whereNotNull('last_run_at');
    }

    /**
     * Includes used Once rules so their skip history can count later matches.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    private static function keepEventListeners(Builder $query): void
    {
        $query->where(static fn (Builder $waiting) => $waiting->where('status', AutomationStatus::On)
            ->orWhere(self::keepUsedOnce(...)));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the automations a user made, without those that only try a draft.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offered(Builder $query): void
    {
        $query->whereNot('status', AutomationStatus::Trial);
    }

    /**
     * Keeps the ones these runs belong to.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $runIds
     */
    #[Scope]
    protected function behindRuns(Builder $query, array $runIds): void
    {
        $query->whereIn('id', AutomationRun::query()->whereKey($runIds)->select('automation_id'));
    }

    /**
     * Keeps the automation behind the run, while this attempt of it still waits for its work.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     * @param  int  $version
     */
    #[Scope]
    protected function waitingOnRun(Builder $query, string $runId, int $version): void
    {
        $waiting = AutomationRun::query()->waiting()->whereKey($runId)->where('version', $version);

        $query->whereIn('id', $waiting->select('automation_id'));
    }

    /**
     * Keeps automations whose name or watched phrase contains the search words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingDefinition(Builder $query, string $words): void
    {
        $escaped = addcslashes($words, '%_\\');
        $pattern = "%{$escaped}%";

        $query->where(static fn (Builder $matching) => $matching->whereLike('title', $pattern)
            ->orWhereLike('trigger->phrase', $pattern));
    }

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
     * Keeps the ones on or off that listen or send in the place from elsewhere, or stand there with reach outside it.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     */
    #[Scope]
    protected function reachingThrough(Builder $query, string $place): void
    {
        $query->whereIn('status', [AutomationStatus::On, AutomationStatus::Off])
            ->where(static fn (Builder $reach) => $reach->where('destination', $place)
                ->orWhere('said_place', $place)
                ->orWhere(self::keepReachFrom(?, $place)));
    }

    /**
     * Keeps active automations that wait for words, in any record.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForAnyWords(Builder $query): void
    {
        self::keepEventListeners($query);

        $query->whereNotNull('said_word');
    }

    /**
     * Keeps those that wait for any event.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waitingForAnyEvent(Builder $query): void
    {
        self::keepEventListeners($query);

        $query->whereNotNull('event_key');
    }

    /**
     * Keeps those that wait for one of the keys in one of the records.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $places
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function waitingForMoments(Builder $query, array $places, array $keys): void
    {
        self::keepEventListeners($query);

        $query->whereIn('event_key', $keys)->where(static fn (Builder $listening) => $listening
            ->whereIn('said_place', $places)
            ->orWhere(static fn (Builder $local) => $local->whereNull('said_place')->whereIn('place', $places)));
    }

    /**
     * Keeps active automations in the record waiting for one of the words from this speaker or anyone.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     * @param  list<string>  $words
     * @param  string  $actorId
     */
    #[Scope]
    protected function waitingForWords(Builder $query, string $place, array $words, string $actorId): void
    {
        self::keepEventListeners($query);

        $query->where(self::keepListenersTo(?, $place))
            ->whereIn('said_word', $words)
            ->where(static fn (Builder $waiting) => $waiting->whereNull('said_actor_id')
                ->orWhere('said_actor_id', $actorId));
    }

    /**
     * Keeps automations that wait for the words of this speaker by name, and not for those of anyone.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function waitingForSpeaker(Builder $query, string $actorId): void
    {
        $query->where('said_actor_id', $actorId);
    }

    /**
     * Keeps automations in the place that listen for the named event.
     *
     * @param  Builder<self>  $query
     * @param  string  $place
     * @param  string  $key
     * @return void
     */
    #[Scope]
    protected function waitingForEvent(Builder $query, string $place, string $key): void
    {
        self::keepEventListeners($query);

        $query->where('event_key', $key)->where(self::keepListenersTo(?, $place));
    }

    /**
     * Keeps those that wait for a decision on their reach, or were refused it.
     *
     * @param  Builder<self>  $query
     * @return void
     */
    #[Scope]
    protected function heldBack(Builder $query): void
    {
        $query->whereIn('decision', [ReachDecision::Pending, ReachDecision::Declined]);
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

    /**
     * Whether the check after the change runs the same as the one before.
     *
     * @param  CheckTriggerData  $check
     * @param  Option<CheckTriggerData>  $after
     * @return bool
     */
    private static function isRunBy(CheckTriggerData $check, Option $after = new None()): bool
    {
        return $after->filter(self::runsSameAs(?, $check))->isDefined();
    }

    /**
     * Whether the one check runs the target and command of the other.
     */
    private static function runsSameAs(CheckTriggerData $next, CheckTriggerData $check): bool
    {
        return $next->runs($check->target, $check->command);
    }
}
