<?php

declare(strict_types=1);

namespace App\Http\Pages\Activity;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class ActivityPageData extends LayoutPageData
{
    /**
     * @use Buildable<ActivityPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = ActivityPageDataFields::class;
}
