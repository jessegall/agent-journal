<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One action of the Danger section: what it is called, the line that says what it does when its name does not, and its button.
 */
#[TypeScript]
final class DangerActionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  PageActionData  $action
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $line,
        public readonly PageActionData $action,
    ) {}
}
