<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class HomePageData extends LayoutPageData
{
    /**
     * @use Buildable<HomePageDataFields>
     */
    use Buildable;

    protected const string FIELDS = HomePageDataFields::class;
}
