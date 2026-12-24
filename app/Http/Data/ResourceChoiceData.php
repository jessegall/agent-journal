<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One slider of the Resources section: the setting it changes, the value a user chose and what can be chosen.
 */
#[TypeScript]
final class ResourceChoiceData extends JournalData
{
    /**
     * @param  string  $key  the key of the setting
     * @param  Option<int>  $chosen  none while the journal calculates it
     * @param  int  $least
     * @param  int  $most
     * @param  int  $step
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $chosen,
        public readonly int $least,
        public readonly int $most,
        public readonly int $step,
    ) {}
}
