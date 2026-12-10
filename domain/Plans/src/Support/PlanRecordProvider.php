<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Models\Support\JournalBuilder;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Pages\Data\RecordCard;
use Domain\Plans\Models\Plan;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Plans as linkable records: every signed-in actor reads and changes every plan, as Plans' own commands allow.
 *
 * @deprecated
 */
#[Scoped]
final readonly class PlanRecordProvider implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Plan>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'plan';
    }

    protected function linkType(): string
    {
        return Plan::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $this->actors->actor();

        return Plan::query();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard($record, "plan {$record->number}", $record->title, "/plans/{$record->number}");
    }

    protected function canChange(Model $record): bool
    {
        return true;
    }
}
