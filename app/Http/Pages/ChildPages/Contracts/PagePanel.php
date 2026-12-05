<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Contracts;

use App\Http\Pages\ChildPages\Data\PagePanelData;

interface PagePanel
{
    public static function descriptor(): PagePanelData;

    /** @return array<string, mixed> */
    public function properties(): array;
}
