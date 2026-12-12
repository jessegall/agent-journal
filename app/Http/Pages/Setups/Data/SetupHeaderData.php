<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar above a page in the setup frame: the name of what it belongs to, the stage dots and the way to skip the setup,
 * neither on a page outside the stages.
 */
#[TypeScript]
final class SetupHeaderData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly int|null $stage,
        public readonly int $stageCount,
        public readonly SetupActionData|Optional $skip = new Optional(),
    ) {}
}
