<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One action of the Danger section: what it is called, the line that says what it does, and its button.
 */
#[TypeScript]
final class DangerActionData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        public readonly PageActionData $action,
    ) {}
}
