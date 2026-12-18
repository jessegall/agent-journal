<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Shell\Classifying\Enums\Action;

/**
 * The shape of a segment, the program it runs and the actions an agent says it takes.
 */
final class CreateLearnedClassificationData extends JournalDto
{
    /**
     * @param  string  $shape
     * @param  string  $program
     * @param  list<Action>  $actions
     */
    public function __construct(
        public readonly string $shape,
        public readonly string $program,
        public readonly array $actions,
    ) {}
}
