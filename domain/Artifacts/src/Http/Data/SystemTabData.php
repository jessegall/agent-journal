<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One tab of the page of a design system.
 */
#[TypeScript]
final class SystemTabData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isOpen,
        public readonly bool $asks,
    ) {}
}
