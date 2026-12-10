<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\RecordMetadata;
use App\Records\RecordNumber;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesProjectRecord
{
    use IncludesNumberFields;
    use IncludesRecordMetadata;

    #[Computed, Ulid]
    public string $projectId {
        get => $this->projectRecord->projectId;
    }

    #[Computed, Hidden]
    public RecordMetadata $recordMetadata {
        get => $this->projectRecord->record;
    }

    #[Computed, Hidden]
    public RecordNumber $recordNumber {
        get => $this->projectRecord->number;
    }
}
