<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A group of the side navigation, such as Work: its key and its label.
 */
#[TypeScript]
final class NavigationGroupData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {}
}
