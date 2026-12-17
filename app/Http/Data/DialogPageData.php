<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The frame of a dialog page: its title, the address Close goes to when the dialog was not opened over another page, and
 * the values the page behind it is opened with once the dialog closes.
 */
#[TypeScript]
final class DialogPageData extends JournalData
{
    /**
     * What the dialog says while its body loads.
     */
    #[Computed]
    public string $loadingLabel {
        get => __('core.dialog_page.loading_label');
    }

    /**
     * @param  string  $title  the dialog's title
     * @param  string  $closeHref  where Close goes when nothing stands behind the dialog
     * @param  array<string, string>  $closeValues  the values the page behind is opened with when the dialog closes, such
     *                                              as the project it made
     */
    public function __construct(
        public readonly string $title,
        public readonly string $closeHref,
        public readonly array $closeValues,
    ) {}
}
