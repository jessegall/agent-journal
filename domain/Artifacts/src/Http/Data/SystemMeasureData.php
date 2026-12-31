<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One named measure, such as a corner or a space.
 */
#[TypeScript]
final class SystemMeasureData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<string>  $value
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $value,
    ) {}
}
