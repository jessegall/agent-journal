<?php

declare(strict_types=1);

namespace Domain\Automation\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\SequenceNumber;
use App\Engine\Domains\Concerns\MatchesNumber;
use App\Engine\Domains\Contracts\ApiRecordProvider;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Carbon\CarbonInterface;
use Domain\Automation\Data\ActionData;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Data\OutcomeData;
use Domain\Automation\Data\SwitchAutomationData;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Events\AutomationCreated;
use Domain\Automation\Events\AutomationDeleted;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Events\AutomationRunEnded;
use Domain\Automation\Events\AutomationRunStarted;
use Domain\Automation\Events\AutomationSwitched;
use Domain\Automation\Events\AutomationUpdated;
use Domain\Automation\Exceptions\AutomationRefused;
use Domain\Automation\Models\Concerns\Api\AutomationRelationApi;
use Domain\Automation\Resources\AutomationResource;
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
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => AutomationStatus::On,
        'version' => 1,
    ];

    /**
     * {@inheritDoc}
     *
     * @column trigger \Domain\Automation\Data\TimeTriggerData
     * @column action \Domain\Automation\Data\ActionData
     * @column next_at \App\Engine\Options\ClearableOption<string>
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
            'version' => 'integer',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new automation with the next automation number, on at once.
     */
    public static function create(Actor $actor, ActionData $action, CreateAutomationData $data): self
    {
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
     * another one is for who chose it. One that is off stays off; any other runs again at its new time.
     */
    public function updateWith(ActionData $action, UpdateAutomationData $data): void
    {
        $this->assertVersion($data->version);

        $this->fillFromData($data);

        $this->action = $action->inPlaceOf($this->action);

        if ($this->status->isNot(AutomationStatus::Off)) {
            $this->turnOn();
        }

        $this->saveNextVersion();

        $this->raise(new AutomationUpdated($this->id, $this->place));
    }

    /**
     * Switches the automation on, to run at its time, or off, from the version its switch was shown for. A run that did
     * not do its work yet does nothing any more.
     */
    public function switchWith(SwitchAutomationData $data): void
    {
        $this->assertVersion($data->version);

        if ($data->isOn) {
            $this->turnOn();
        } else {
            $this->status = AutomationStatus::Off;

            $this->next_at->clear();
        }

        $this->saveNextVersion();

        $this->raise(new AutomationSwitched($this->id, $this->place, $this->status));
    }

    /**
     * The run for the occurrence, after which it has no next time; none when the automation changed or was switched off
     * since the occurrence was picked, or when it already has a run for it.
     *
     * @param  OccurrenceData  $occurrence
     * @return Option<AutomationRun>
     */
    public function admit(OccurrenceData $occurrence): Option
    {
        if (! $this->mayRunFor($occurrence)) {
            return None::create();
        }

        $this->next_at->clear();

        $this->save();

        $run = AutomationRun::create($this, $occurrence);

        $this->raise(new AutomationRunStarted($this->id, $this->place, $run->id));

        return new Some($run);
    }

    /**
     * Ends the run with the receipt of its work, after which the automation is done.
     */
    public function complete(AutomationRun $run, OutcomeData $outcome): void
    {
        $run->succeed($outcome);

        $this->settle($run, AutomationStatus::Done);
    }

    /**
     * Ends the run as failed, after which the automation needs someone to look at it.
     */
    public function fail(AutomationRun $run, FailureData $failure): void
    {
        $run->fail($failure);

        if ($this->stillAsksFor($run)) {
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
     * Whether the automation is on and still as it was when the run started.
     */
    public function stillAsksFor(AutomationRun $run): bool
    {
        return $this->status->is(AutomationStatus::On) && $this->version === $run->version;
    }

    // ----------[ Getters ]----------

    /**
     * Its time, as it is picked now.
     */
    public function pickedTime(): OccurrenceData
    {
        return OccurrenceData::ofTime($this->trigger->moment(), $this->version);
    }

    /**
     * The record the automation stands in.
     */
    public function placeReference(): RecordReference
    {
        return RecordReference::fromText($this->place);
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
    private function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw AutomationRefused::changedMeanwhile($this->title);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Makes the automation run at the time of its trigger; refused for a time that is over or that no clock shows.
     */
    private function turnOn(): void
    {
        if (! $this->trigger->isOnClock()) {
            throw AutomationRefused::timeSkipped($this->trigger->timezone);
        }

        $moment = $this->trigger->moment();

        if ($moment->isPast()) {
            throw AutomationRefused::timePassed();
        }

        $this->status = AutomationStatus::On;
        $this->next_at = $moment;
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
        $this->raise(new AutomationRunEnded($this->id, $this->place, $run->id, $run->status));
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
     * Whether the automation is still as the occurrence was picked from it, and has no run for it.
     */
    private function mayRunFor(OccurrenceData $occurrence): bool
    {
        return $this->status->is(AutomationStatus::On)
            && $this->version === $occurrence->version
            && $this->runs()->forOccurrence($occurrence->key)->doesntExist();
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
