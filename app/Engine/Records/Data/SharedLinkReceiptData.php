<?php

declare(strict_types=1);

namespace App\Engine\Records\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the browser gets back for a link it asked for, to put its key after the address.
 */
#[TypeScript]
final class SharedLinkReceiptData extends JournalData
{
    /**
     * @param  string  $operationId
     * @param  int  $generation
     * @param  string  $origin
     * @param  Option<string>  $expiresAt  none for a link that never ends
     * @param  bool  $asksPassword
     */
    public function __construct(
        public readonly string $operationId,
        public readonly int $generation,
        public readonly string $origin,
        public readonly Option $expiresAt,
        public readonly bool $asksPassword,
    ) {}
}
