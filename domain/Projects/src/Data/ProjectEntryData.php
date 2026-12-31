<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Projects\Enums\ProjectEntryType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something in a folder of a project. A private file shows by its name and never opens.
 */
#[TypeScript]
final class ProjectEntryData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly ProjectEntryType $type,
        public readonly bool $isPrivate,
    ) {}
}
