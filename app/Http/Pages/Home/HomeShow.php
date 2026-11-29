<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Data\Pages\HomeData;
use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\NativePage;

/**
 * Home: the saved layouts and the windows the installed domains put on it, drawn whole by the desk part, since each
 * window brings its own prop and moves in the browser.
 */
final readonly class HomeShow extends HomePage
{
    public function of(HomeData $home): DeclaredLayoutData
    {
        return NativePage::of('home', LayoutNativeData::build()->component('web/HomeDeskPart')->props($home)->finish());
    }
}
