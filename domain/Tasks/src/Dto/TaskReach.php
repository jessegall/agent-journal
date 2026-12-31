<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How hard a task an agent reaches, with the project it works in.
 */
final readonly class TaskReach
{
    /**
     * @param  int  $reach
     * @param  Option<string>  $projectId
     */
    public function __construct(
        public int $reach,
        public Option $projectId = new None(),
    ) {}
}
