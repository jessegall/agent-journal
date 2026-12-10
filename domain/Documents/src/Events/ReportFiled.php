<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Actors\ActorReference;
use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A report was filed. It carries ids and the number, never the text.
 *
 * @deprecated
 */
final readonly class ReportFiled implements ClientUpdate, DocumentEvent, ListSubjectFact
{
    public function __construct(
        public string $reportId,
        public int $number,
        public ActorReference $actor,
    ) {}

    /**
     * The reports list and the readers of the report.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Reports);
    }
}
