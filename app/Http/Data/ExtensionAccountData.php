<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account that was tried on a repository nothing was found in.
 */
#[TypeScript]
final class ExtensionAccountData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $line,
    ) {}
}
