<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One way to add something on a list's start or landing page, drawn as a card: its icon, its title, a line on what it
 * does and the action it runs.
 */
#[TypeScript]
final class WayData extends JournalData
{
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $line,
        public readonly PageActionData $action,
    ) {}

    /**
     * The way that runs the action, named after it, with a line on what it does.
     */
    public static function of(Icon $icon, PageActionData $action, string $line): self
    {
        return self::from([
            'icon' => $icon,
            'title' => $action->label,
            'line' => $line,
            'action' => $action,
        ]);
    }

    /**
     * The way that opens the page's dialog, such as writing a record in its form.
     */
    public static function dialog(Icon $icon, DialogReferenceData $dialog, string $label, string $line): self
    {
        $action = PageActionData::dialog($label, $dialog);

        return self::of($icon, $action, $line);
    }

    /**
     * The way that has an agent draft the dialog's record for you to check.
     */
    public static function draft(DialogReferenceData $dialog, string $label, string $line): self
    {
        $action = PageActionData::draft($label, $dialog);

        return self::of(Icon::Agents, $action, $line);
    }
}
