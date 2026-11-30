<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Pages\Page;

use App\Data\Pages\HomeData;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Native\NativePage;

/**
 * Home: the saved layouts and the windows the installed domains put on it, drawn whole by the desk part, since each
 * window brings its own prop and moves in the browser.
 */
final readonly class HomeShow extends Page
{
    public function of(HomeData $home): DeclaredLayoutData
    {
        return NativePage::of('home', LayoutNativeData::build()->component('web/HomeDeskPart')->props($home)->finish());
    }
}
