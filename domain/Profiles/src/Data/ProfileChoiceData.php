<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value a setting of a profile can take, with the words it shows.
 */
#[TypeScript]
final class ProfileChoiceData extends JournalData
{
    public function __construct(
        public readonly string $value,
        public readonly string $label,
    ) {}
}
