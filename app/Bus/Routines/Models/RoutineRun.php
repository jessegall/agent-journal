<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Accounts\Models\SignInAttempt;
use App\Bus\Routines\Contracts\RoutineData;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Models\Concerns\Api\RoutineRunRelationApi;
use App\Bus\Routines\RoutinePayload;
use App\Bus\Routines\RoutineScanPage;
use App\Bus\Routines\RoutineSubject;
use App\Bus\Routines\RoutineType;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\Concerns\BuildsJournalQueries;
use App\Models\Support\Contracts\Identifiable;
use App\Models\Support\Contracts\LockingModel;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\HasUlidKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Data;

/**
 * @property string $id
 * @property string $type
 * @property int $version
 * @property string $subject_key
 * @property array<array-key, mixed> $input
 * @property RoutineStatus $status
 * @property array<array-key, mixed>|null $result
 * @property array<array-key, mixed>|null $failure
 * @property int $next_sequence
 * @property bool $poll_dirty
 * @property array<array-key, mixed>|null $last_observation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, SignInAttempt> $containerRunSignInAttempts
 * @property-read int|null $container_run_sign_in_attempts_count
 * @property-read Collection<int, RoutineEntry> $routineEntries
 * @property-read int|null $routine_entries_count
 * @property-read RoutineType $routine_type
 * @property-read Collection<int, RoutineUpdate> $routineUpdates
 * @property-read int|null $routine_updates_count
 * @property-read Collection<int, SignInAttempt> $uidProbeRunSignInAttempts
 * @property-read int|null $uid_probe_run_sign_in_attempts_count
 *
 * @mixin \Eloquent
 */
final class RoutineRun extends Model implements Identifiable, LockingModel, RootModel
{
    use BuildsJournalQueries;
    use HasUlidKey;
    use Linkable;
    use RoutineRunRelationApi;

    protected $table = 'workflows';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'input' => 'array',
            'status' => RoutineStatus::class,
            'result' => 'array',
            'failure' => 'array',
            'next_sequence' => 'integer',
            'poll_dirty' => 'boolean',
            'last_observation' => 'array',
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Records the new observation once and reports whether it changed.
     */
    public function recordChangedObservation(Data&RoutineData $observed): bool
    {
        $canonical = RoutinePayload::canonical($observed->toArray());
        $observation = ['digest' => hash('sha256', serialize($canonical))];

        if ($this->hasAlreadyObserved($observation)) {
            return false;
        }

        $this->last_observation = $observation;
        $this->save();

        return true;
    }

    /**
     * Claims the run, which is now running.
     */
    public function claim(): void
    {
        $this->setStatus(RoutineStatus::Running);
    }

    /**
     * Parks the run until what it waits for arrives.
     */
    public function wait(): void
    {
        $this->setStatus(RoutineStatus::Waiting);
    }

    /**
     * Starts undoing the run's steps after it failed with this code.
     */
    public function beginUndo(string $code): void
    {
        $this->settle(RoutineStatus::Undoing, null, ['code' => $code]);
    }

    /**
     * Marks the run failed once its steps are undone.
     */
    public function finishUndo(): void
    {
        $this->setStatus(RoutineStatus::Failed);
    }

    /**
     * Takes the run's next place in its order of steps and moves the counter on.
     */
    public function takeSequence(): int
    {
        $sequence = $this->next_sequence;
        $this->next_sequence++;
        $this->save();

        return $sequence;
    }

    /**
     * Ends the run with its result.
     *
     * @param  array<string, mixed>  $result
     */
    public function complete(array $result): void
    {
        $this->settle(RoutineStatus::Completed, $result);
    }

    /**
     * Ends the run as failed with this code.
     */
    public function fail(string $code): void
    {
        $this->settle(RoutineStatus::Failed, null, ['code' => $code]);
    }

    /**
     * Stops the run as blocked by this failure, until someone acts on it.
     *
     * @param  array<string, mixed>  $failure
     */
    public function block(array $failure): void
    {
        $this->settle(RoutineStatus::Blocked, null, $failure);
    }

    // ----------[ Predicates ]----------

    public function hasResult(): bool
    {
        return $this->status === RoutineStatus::Completed && $this->result !== null;
    }

    // ----------[ Accessors ]----------

    /**
     * @return Attribute<RoutineType, never>
     */
    protected function routineType(): Attribute
    {
        return Accessor::get(fn () => new RoutineType($this->type, $this->version));
    }

    // ----------[ Internals ]----------

    /**
     * @param  array<string|int, mixed>  $input
     */
    private function fillRequest(RoutineType $type, string $subjectKey, array $input): void
    {
        $this->type = $type->name;
        $this->version = $type->version;
        $this->subject_key = $subjectKey;
        $this->input = $input;
        $this->status = RoutineStatus::Ready;
        $this->next_sequence = 1;
    }

    private function setStatus(RoutineStatus $status): void
    {
        $this->status = $status;
        $this->save();
    }

    /**
     * @param  array<string, mixed>|null  $result
     * @param  array<string, mixed>|null  $failure
     */
    private function settle(RoutineStatus $status, array|null $result = null, array|null $failure = null): void
    {
        $this->status = $status;
        $this->result = $result;
        $this->failure = $failure;
        $this->save();
    }

    // ----------[ Queries ]----------

    /**
     * @param  array<string|int, mixed>  $input
     */
    public static function prepare(RoutineType $type, string $subjectKey, array $input): self
    {
        $run = new self();
        $run->fillRequest($type, $subjectKey, $input);
        $run->save();

        return $run;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSubject(Builder $query, RoutineSubject $subject): void
    {
        $query->where('type', $subject->type->name)->where('subject_key', $subject->key);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueAfter(Builder $query, RoutineScanPage $page): void
    {
        $statuses = array_filter(RoutineStatus::cases(), static fn (RoutineStatus $status) => $status->isRunnable());
        $query->whereIn('status', $statuses)->orderBy('id')->limit(RoutineScanPage::LIMIT);

        if ($page->afterId !== null) {
            $query->where('id', '>', $page->afterId);
        }
    }

    /**
     * The routine entries of the record.
     *
     * @return HasMany<RoutineEntry, $this>
     */
    public function routineEntries(): HasMany
    {
        return $this->hasMany(RoutineEntry::class, 'workflow_id');
    }

    /**
     * The routine updates of the record.
     *
     * @return HasMany<RoutineUpdate, $this>
     */
    public function routineUpdates(): HasMany
    {
        return $this->hasMany(RoutineUpdate::class, 'run_id');
    }

    /**
     * The container run sign in attempts of the record.
     *
     * @return HasMany<SignInAttempt, $this>
     */
    public function containerRunSignInAttempts(): HasMany
    {
        return $this->hasMany(SignInAttempt::class, 'container_run_id');
    }

    /**
     * The uid probe run sign in attempts of the record.
     *
     * @return HasMany<SignInAttempt, $this>
     */
    public function uidProbeRunSignInAttempts(): HasMany
    {
        return $this->hasMany(SignInAttempt::class, 'uid_probe_run_id');
    }

    /** @param  array<array-key, mixed>  $observation */
    private function hasAlreadyObserved(array $observation): bool
    {
        return $this->last_observation === $observation;
    }
}
