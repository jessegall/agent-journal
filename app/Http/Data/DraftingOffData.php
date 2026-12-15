<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why no agent can draft a form now, and the link to what turns drafting on again.
 */
#[TypeScript]
final class DraftingOffData extends JournalData
{
    public function __construct(
        public readonly string $text,
        public readonly PageLinkData $link,
    ) {}
}
