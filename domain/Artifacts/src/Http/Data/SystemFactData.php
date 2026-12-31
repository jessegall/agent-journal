<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a short list: a name and what it is.
 */
#[TypeScript]
final class SystemFactData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $value
     * @param  bool  $isGood
     */
    public function __construct(
        public readonly string $label,
        public readonly Option $value,
        public readonly bool $isGood,
    ) {}
}
