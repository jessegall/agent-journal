<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as the page of a profile lists it: its id, its name and when to read it.
 */
#[TypeScript]
final class ProfileSkillData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly string $line,
    ) {}
}
