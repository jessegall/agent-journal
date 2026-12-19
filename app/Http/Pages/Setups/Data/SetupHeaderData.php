<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The bar above a page in the setup frame: the name of what it belongs to, the stage dots and the way to skip the setup,
 * neither on a page outside the stages.
 */
#[TypeScript]
final class SetupHeaderData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<int>  $stage
     * @param  int  $stageCount
     * @param  SetupActionData|Optional  $skip
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $stage,
        public readonly int $stageCount,
        public readonly SetupActionData|Optional $skip = new Optional(),
    ) {}
}
