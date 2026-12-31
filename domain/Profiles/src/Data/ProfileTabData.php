<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link to one part of a profile's page, and whether that part is open.
 */
#[TypeScript]
final class ProfileTabData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}
}
