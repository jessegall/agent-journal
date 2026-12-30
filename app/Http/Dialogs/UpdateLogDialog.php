<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Engine\Updates\Contracts\UpdateFolder;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Dialogs\Data\UpdateLogData;
use App\Http\Support\UpdateLogLines;
use Override;

/**
 * The last lines of what the last update printed, as the host updater kept them.
 */
#[DialogComponent('pages/settings/partials/UpdateLogDialog')]
final readonly class UpdateLogDialog implements PageDialog
{
    /**
     * How many of the last update's lines the dialog shows.
     */
    private const int LOG_LINES = 200;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * The action that opens the dialog.
     */
    public static function openAction(): PageActionData
    {
        return PageActionData::dialog(
            __('core.pages.settings.version.log_dialog.open_label'),
            DialogReferenceData::to(self::class),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): UpdateLogData
    {
        $lines = $this->folder->lastLog()->map(UpdateLogLines::of(...))->getOrElse([]);
        $shown = array_slice($lines, -self::LOG_LINES);

        return UpdateLogData::from([
            'lines' => $shown,
            'before' => count($lines) - count($shown),
        ]);
    }
}
