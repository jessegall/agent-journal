<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the browser gets back for a link it asked for, to put its secret after the address.
 */
#[TypeScript]
final class ArtifactLinkReceiptData extends JournalData
{
    public function __construct(
        public readonly string $operationId,
        public readonly int $generation,
        public readonly string $origin,
        public readonly string $expiresAt,
    ) {}
}
