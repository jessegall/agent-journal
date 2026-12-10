<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Records\RecordNumber;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use App\Deprecated\Records\Concerns\IncludesNumberFields;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;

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
