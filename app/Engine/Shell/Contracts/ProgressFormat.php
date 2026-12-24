<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

/**
 * One way in which commands print how far they are, such as a percentage at the end of a line.
 */
interface ProgressFormat
{
    /**
     * Each percentage the lines hold, in the order they were printed.
     *
     * @param  list<string>  $lines
     * @return list<int>
     */
    public function percentagesIn(array $lines): array;
}
