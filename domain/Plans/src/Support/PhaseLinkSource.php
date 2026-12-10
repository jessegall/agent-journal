<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Actors\Contracts\CurrentActor;
use App\Models\Support\JournalBuilder;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Phase;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Phases as linkable records, read and changed by every signed-in actor like their plans. A phase is numbered
 * within its plan, so a bare phase number names no phase; it is linked from its plan's pages by id.
 *
 * @deprecated
 */
#[Scoped]
final readonly class PhaseLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Phase>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'phase';
    }

    public function identityOf(int $number): RecordIdentity
    {
        throw RecordUnavailable::numbered('phase', $number);
    }

    protected function linkType(): string
    {
        return Phase::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $this->actors->actor();

        return Phase::query()->loadingPlan();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard(
            $record,
            "plan {$record->plan->number}, phase {$record->number}",
            $record->title,
            "/plans/{$record->plan->number}/phases/{$record->number}",
        );
    }

    protected function canChange(Model $record): bool
    {
        return true;
    }
}
