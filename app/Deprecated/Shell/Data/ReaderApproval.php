<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The reader revision and the reader proof a test, check or build rule was approved with, so the approval binds that exact reader.
 *
 * @deprecated
 */
#[MapName(SnakeCaseMapper::class)]
final class ReaderApproval extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $proofId,
    ) {}

}
