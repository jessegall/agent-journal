<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A saved key a sign-in points at: its name and its page.
 */
#[TypeScript]
final class SavedKeyLinkData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
    ) {}
}
