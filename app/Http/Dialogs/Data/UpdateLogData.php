<?php

declare(strict_types=1);

namespace App\Http\Dialogs\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last lines the last update printed.
 */
#[TypeScript]
final class UpdateLogData extends JournalData
{
    /**
     * @param  Option<string>  $log  none when the update kept no log
     */
    public function __construct(public readonly Option $log) {}
}
