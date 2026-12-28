<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place in the sidebar: that of a page, or of the rows a source makes of its records, by its key, and the group or the
 * section it stands in.
 */
#[TypeScript]
final class NavigationPlaceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $group,
        public readonly bool $holdsRows,
    ) {}
}
