<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Accounts\Models\SignInAttempt;
use App\Bus\Routines\Models\Concerns\Api\RoutineRunRelationApi;
use App\Bus\Routines\RoutineData;
use App\Bus\Routines\RoutinePayload;
use App\Bus\Routines\RoutineScanPage;
use App\Bus\Routines\RoutineStatus;
use App\Bus\Routines\RoutineSubject;
use App\Bus\Routines\RoutineType;
use App\Mcp\Concerns\Linkable;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Eloquent\HasUlidKey;
use Domain\Integrations\Models\GithubImport;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\LaravelData\Data;

/**
 * @property string $id
 * @property string $type
 * @property int $version
 * @property string $subject_key
 * @property array<string|int, mixed> $input
 * @property RoutineStatus $status
 * @property array<string, mixed>|null $result
 * @property array<string, mixed>|null $failure
 * @property int $next_sequence
 * @property array<string, mixed>|null $last_observation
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

        if ($this->last_observation === $observation) {
            return false;
        }

        $this->last_observation = $observation;
        $this->save();

        return true;
    }

    public function claim(): void
    {
        $this->setStatus(RoutineStatus::Running);
    }

    public function wait(): void
    {
        $this->setStatus(RoutineStatus::Waiting);
    }

    public function beginUndo(string $code): void
    {
        $this->settle(RoutineStatus::Undoing, null, ['code' => $code]);
    }

    public function finishUndo(): void
    {
        $this->setStatus(RoutineStatus::Failed);
    }

    public function takeSequence(): int
    {
        $sequence = $this->next_sequence;
        $this->next_sequence++;
        $this->save();

        return $sequence;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function complete(array $result): void
    {
        $this->settle(RoutineStatus::Completed, $result, null);
    }

    public function fail(string $code): void
    {
        $this->settle(RoutineStatus::Failed, null, ['code' => $code]);
    }

    /**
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

    // ----------[ Getters ]----------

    public function routineType(): RoutineType
    {
        return new RoutineType($this->type, $this->version);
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
    private function settle(RoutineStatus $status, array|null $result, array|null $failure): void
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
     * The github imports of the record.
     *
     * @return HasMany<GithubImport, $this>
     */
    public function githubImports(): HasMany
    {
        return $this->hasMany(GithubImport::class, 'clone_run_id');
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
}
