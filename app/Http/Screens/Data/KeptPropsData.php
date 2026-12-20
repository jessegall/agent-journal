<?php

declare(strict_types=1);

namespace App\Http\Screens\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The props a page leaves out because the browser has them, and the address of the page it has them from.
 */
#[TypeScript]
final class KeptPropsData extends JournalData
{
    /**
     * @param  string  $from
     * @param  list<string>  $names
     */
    public function __construct(public readonly string $from, public readonly array $names) {}
}
