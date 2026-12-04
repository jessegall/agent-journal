<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;
use App\Records\Contracts\RecordChanged;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * A document or report was settled as needing no more attention. It carries ids only.
 */
final readonly class RecordSettled implements ClientUpdate, DocumentEvent, RecordChanged
{
    use DefersUntilCommit;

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
}
