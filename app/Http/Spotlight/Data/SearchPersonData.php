<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who wrote a text a search found.
 */
#[TypeScript]
final class SearchPersonData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<DriverMarkData>  $mark  none for a person
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $mark,
    ) {}
}
