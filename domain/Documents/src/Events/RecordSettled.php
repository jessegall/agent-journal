<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Models\Support\Contracts\Identifiable;
use App\Records\Contracts\RecordChanged;
use App\Support\Data\RecordIdentity;

/**
 * A document or report was settled as needing no more attention. It carries ids only.
 *
 * @deprecated
 */
final readonly class RecordSettled implements ClientUpdate, DocumentEvent, ListSubjectFact, RecordChanged
{
    public RecordIdentity $record;

    public function __construct(Identifiable $record)
    {
        $this->record = RecordIdentity::of($record);
    }

    public function recordType(): string
    {
        return $this->record->type;
    }

    public function recordId(): string
    {
        return $this->record->id;
    }

    /**
     * The documents and reports lists, since either kind of record settles.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Documents);
        yield ListSubject::of(PageData::Reports);
    }
}
