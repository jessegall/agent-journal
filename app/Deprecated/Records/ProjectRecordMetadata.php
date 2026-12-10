<?php

declare(strict_types=1);

namespace App\Deprecated\Records;

use App\Deprecated\Records\RecordNumber;
use App\Deprecated\Records\RecordMetadata;
/**
 * @deprecated
 */
final readonly class ProjectRecordMetadata
{
    public function __construct(
        public string $projectId,
        public RecordNumber $number,
        public RecordMetadata $record,
    ) {}
}
