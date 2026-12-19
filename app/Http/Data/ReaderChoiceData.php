<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value of a reader's setting: its label, the action that sets it, and whether it is the value now.
 */
#[TypeScript]
final class ReaderChoiceData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly PageActionData $action,
        public readonly bool $isCurrent,
    ) {}

    /**
     * The choice that does the action and is named after it.
     */
    public static function ofAction(PageActionData $action, bool $isCurrent): self
    {
        return self::from([
            'label' => $action->label,
            'action' => $action,
            'isCurrent' => $isCurrent,
        ]);
    }
}
