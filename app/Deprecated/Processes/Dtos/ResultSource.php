<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ResultSource extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $segmentRunId,
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $ruleRevisionId,
    ) {}
}
