<?php

declare(strict_types=1);

namespace App\Records;

final readonly class ProjectRecordMetadata
{
    public function __construct(
        public string $projectId,
        public RecordNumber $number,
        public RecordMetadata $record,
    ) {}
}
