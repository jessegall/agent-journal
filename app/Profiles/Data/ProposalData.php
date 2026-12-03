<?php

declare(strict_types=1);

namespace App\Profiles\Data;

use App\Profiles\Resources\Pages\DeclarationData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One proposal answering the request: its state, author and every revision, newest first.
 */
#[TypeScript]
final class ProposalData extends Data
{
    /**
     * @param  list<DeclarationData>  $revisions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $state,
        public readonly int $currentRevision,
        public readonly string $author,
        #[DataCollectionOf(DeclarationData::class)]
        public readonly array $revisions,
    ) {}
}
