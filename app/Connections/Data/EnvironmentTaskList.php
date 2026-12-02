<?php

declare(strict_types=1);

namespace App\Connections\Data;

use Spatie\LaravelData\Dto;

/**
 * How many tasks of one environment the acting user holds, and the first of them by number.
 */
final class EnvironmentTaskList extends Dto
{
    /**
     * @param  list<EnvironmentTask>  $tasks
     */
    public function __construct(public readonly int $count, public readonly array $tasks) {}
}
