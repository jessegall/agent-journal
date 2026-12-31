<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the browser gets back for a link it asked for, to put its secret after the address.
 */
#[TypeScript]
final class ArtifactLinkReceiptData extends JournalData
{
    /**
     * @param  string  $operationId
     * @param  int  $generation
     * @param  string  $origin
     * @param  Option<string>  $expiresAt  none for a link that never ends
     * @param  bool  $asksPassword  whether the password was kept with the link
     */
    public function __construct(
        public readonly string $operationId,
        public readonly int $generation,
        public readonly string $origin,
        public readonly Option $expiresAt,
        public readonly bool $asksPassword,
    ) {}
}
