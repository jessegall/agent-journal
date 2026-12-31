<?php

declare(strict_types=1);

namespace App\Http\Charts\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Charts\ChartNumbersData;

/**
 * Gives the numbers of the chart lines that start with its word, such as those of saved measurements.
 */
interface ChartSource
{
    /**
     * The first word of the lines it reads.
     */
    public function word(): string;

    /**
     * The numbers of each line as the viewer may see them, in one read for all of them.
     *
     * @param  list<string>  $lines
     * @param  Actor  $viewer
     * @return list<ChartNumbersData>
     */
    public function readMany(array $lines, Actor $viewer): array;
}
