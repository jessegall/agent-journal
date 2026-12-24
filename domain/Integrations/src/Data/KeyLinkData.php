<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A saved key an integration points at: its name and its page.
 */
#[TypeScript]
final class KeyLinkData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
    ) {}
}
