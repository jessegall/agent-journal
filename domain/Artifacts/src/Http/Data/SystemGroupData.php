<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A group of components in the list of groups.
 */
#[TypeScript]
final class SystemGroupData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly int $count,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}
}
