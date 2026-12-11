<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageLayoutBase\Pages;

use App\Http\Pages\PageObject;

/**
 * A list page that skips the list page base and would set the frame's texts itself.
 */
final class BarePage extends PageObject
{
    public string $title = 'Bare';

    public function component(): string
    {
        return 'demo/Bare';
    }
}
