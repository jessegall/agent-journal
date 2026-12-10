<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Actors\Contracts\CurrentActor;
use App\Models\Support\JournalBuilder;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Pages\Data\RecordCard;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Tasks as linkable records: every signed-in actor reads and changes every task, as Tasks' own commands allow.
 *
 * @deprecated
 */
#[Scoped]
final readonly class TaskRecordProvider implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Task>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'task';
    }

    protected function linkType(): string
    {
        return Task::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $this->actors->actor();

        return Task::query();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard($record, "task {$record->number}", $record->title, "/tasks/{$record->number}");
    }

    protected function canChange(Model $record): bool
    {
        return true;
    }
}
