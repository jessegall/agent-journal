<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Contracts;

use App\Http\Pages\ChildPages\Data\PagePanelData;

/**
 * @deprecated
 */
interface PagePanel
{
    /**
     * The panel as a page names it: its key, its label and the component that draws it.
     */
    public static function descriptor(): PagePanelData;

    /** @return array<string, mixed> */
    public function properties(): array;
}
