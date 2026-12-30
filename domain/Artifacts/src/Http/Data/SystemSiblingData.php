<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Another component of the same group.
 */
#[TypeScript]
final class SystemSiblingData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}
}
