<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One value of a reader's setting: its label, the action that sets it, and whether it is the value now.
 */
#[TypeScript]
final class ReaderChoiceData extends JournalData
{
    /**
     * @param  string  $label
     * @param  PageActionData  $action
     * @param  bool  $isCurrent
     * @param  Option<int>  $level  how high it stands, for the mark of its setting
     * @param  Option<string>  $line  what it means, below its name
     */
    public function __construct(
        public readonly string $label,
        public readonly PageActionData $action,
        public readonly bool $isCurrent,
        public readonly Option $level = new None(),
        public readonly Option $line = new None(),
    ) {}

    /**
     * The choice with how high it stands, for the mark of its setting, and what it means when that needs a line.
     *
     * @param  int  $level
     * @param  Option<string>  $line
     * @return self
     */
    public function atLevel(int $level, Option $line = new None()): self
    {
        return clone ($this, [
            'level' => new Some($level),
            'line' => $line,
        ]);
    }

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
