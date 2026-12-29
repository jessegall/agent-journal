<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Http\Data\CreationOptionData;

/**
 * The first people a task can be given to, and whether the server has to search for the others.
 */
final class HolderChoices extends JournalDto
{
    /**
     * @param  list<CreationOptionData>  $options
     * @param  bool  $hasMore
     */
    public function __construct(
        public readonly array $options,
        public readonly bool $hasMore,
    ) {}
}
