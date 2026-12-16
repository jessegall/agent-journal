<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The two tabs a list page shows on a phone when what stands beside its list is a page of its own: the name of that and
 * the name of the list. The first is open at the start.
 */
#[TypeScript]
final class PhoneTabsData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $beside,
        public readonly string $list,
    ) {}
}
