<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Contracts;

use App\Deprecated\Http\Pages\Home\Data\HomeFigureData;
use App\Deprecated\Http\Pages\Home\Data\HomeNeedData;

/**
 * One part of the journal that gives Home what needs the owner and how its week went.
 *
 * @deprecated
 */
interface HomeSource
{
    /**
     * What waits on the owner here, most urgent first.
     *
     * @return list<HomeNeedData>
     */
    public function needs(): array;

    /**
     * This week's figures here, each a number and what it counts.
     *
     * @return list<HomeFigureData>
     */
    public function figures(): array;
}
