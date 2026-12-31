<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The press that fetches the newer version of an extension, and the address it goes to.
 */
#[TypeScript]
final class ExtensionUpdateData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $url,
    ) {}
}
