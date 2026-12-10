<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Links;

use App\Actors\Contracts\CurrentActor;
use App\Models\Support\JournalBuilder;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Pages\Data\RecordCard;
use Domain\Documents\Models\Report;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * Published reports are readable link targets and can be linked from when first published.
 *
 * @deprecated
 */
#[Scoped]
final readonly class ReportLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Report>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors) {}

    public function referenceWord(): string
    {
        return 'report';
    }

    protected function linkType(): string
    {
        return Report::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        $this->actors->actor();

        return Report::query()->sharedPublished();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard(
            $record,
            "report {$record->number}",
            $record->title,
            "/documents/reports/{$record->number}",
            $record->abstract,
        );
    }

    protected function canChange(Model $record): bool
    {
        return false;
    }
}
