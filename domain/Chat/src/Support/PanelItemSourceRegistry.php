<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ForRecord;
use Domain\Chat\Contracts\PanelItemSource;
use Domain\Chat\Exceptions\RecordCardConflict;
use Illuminate\Container\Attributes\Scoped;

/**
 * What gives the records of each tab beside a chat as items, by the class of the record.
 */
#[Scoped]
final readonly class PanelItemSourceRegistry
{
    /**
     * The source of each class of record.
     *
     * @var array<class-string, JournalClass<PanelItemSource>>
     */
    private array $sources;

    public function __construct(Journal $journal)
    {
        $sources = $journal->extensions()->implementing(PanelItemSource::class);

        $this->sources = $sources->keyedBy(ForRecord::class, 'model', RecordCardConflict::twoItemSources(...));
    }

    /**
     * What gives the records of the class.
     *
     * @param  class-string<RootModel>  $recordClass
     * @return PanelItemSource
     */
    public function sourceOf(string $recordClass): PanelItemSource
    {
        return $this->sources[$recordClass]->make();
    }
}
