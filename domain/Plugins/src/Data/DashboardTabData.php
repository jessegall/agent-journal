<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page of a project beside the open one: the project itself, or the dashboard of a plugin.
 */
#[TypeScript]
final class DashboardTabData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isOpen = false,
    ) {}
}
