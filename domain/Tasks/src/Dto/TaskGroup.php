<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;

/**
 * Tasks that are done before others, in their own order, with the name an agent reads them under.
 */
final class TaskGroup extends JournalDto
{
    /**
     * @param  string  $name
     * @param  list<string>  $taskIds
     */
    public function __construct(
        public readonly string $name,
        public readonly array $taskIds,
    ) {}
}
