<?php

declare(strict_types=1);

namespace App\Bus\Routines\Models;

use App\Bus\Routines\RoutineStatus;
use App\Bus\Routines\RoutineType;
use App\Support\Eloquent\Concerns\BuildsJournalQueries;
use App\Support\Eloquent\Contracts\Identifiable;
use App\Support\Eloquent\Contracts\LockingModel;
use App\Support\Eloquent\HasUlidKey;
use Illuminate\Database\Eloquent\Model;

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
 */
final class RoutineRun extends Model implements Identifiable, LockingModel
{
    use BuildsJournalQueries;
    use HasUlidKey;

    protected $table = 'workflows';

    /** @return array<string, string> */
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

    /** @param array<string|int, mixed> $input */
    public static function prepare(RoutineType $type, string $subjectKey, array $input): self
    {
        $run = new self();
        $run->type = $type->name;
        $run->version = $type->version;
        $run->subject_key = $subjectKey;
        $run->input = $input;
        $run->status = RoutineStatus::Ready;
        $run->next_sequence = 1;
        $run->save();

        return $run;
    }

    public function routineType(): RoutineType
    {
        return new RoutineType($this->type, $this->version);
    }

    public function claim(): void
    {
        $this->status = RoutineStatus::Running;
        $this->save();
    }

    public function takeSequence(): int
    {
        $sequence = $this->next_sequence;
        $this->next_sequence++;
        $this->save();

        return $sequence;
    }

    /** @param array<string, mixed> $answer */
    public function complete(array $answer): void
    {
        $this->status = RoutineStatus::Completed;
        $this->result = $answer;
        $this->save();
    }

    public function fail(string $code): void
    {
        $this->status = RoutineStatus::Failed;
        $this->failure = ['code' => $code];
        $this->save();
    }

    /** @param array<string, mixed> $failure */
    public function block(array $failure): void
    {
        $this->status = RoutineStatus::Blocked;
        $this->failure = $failure;
        $this->save();
    }
}
