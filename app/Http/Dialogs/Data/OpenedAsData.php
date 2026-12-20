<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Which dialog a page was read with: its key and the record it is about.
 */
#[TypeScript]
final class OpenedAsData extends JournalData
{
    /**
     * @param  string  $key
     * @param  Option<string>  $recordId
     */
    public function __construct(public readonly string $key, public readonly Option $recordId) {}
}
