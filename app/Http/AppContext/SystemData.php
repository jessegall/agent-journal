<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The journal's own state on every page: the version that runs, and whether an update works now.
 */
#[TypeScript]
final class SystemData extends JournalData
{
    public function __construct(
        public readonly string $version,
        public readonly bool $isUpdating,
    ) {}
}
