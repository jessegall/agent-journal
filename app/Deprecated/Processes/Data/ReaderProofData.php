<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A draft reader of the request and, when the journal proved it, the proof with the exit branches it covers.
 *
 * @deprecated
 */
#[TypeScript]
final class ReaderProofData extends Data
{
    /**
     * @param  list<string>  $proofs  each proof as its id with the branches it covers
     */
    public function __construct(
        #[Ulid]
        public readonly string $readerRevisionId,
        public readonly int $declarationRevision,
        public readonly array $proofs,
    ) {}
}
