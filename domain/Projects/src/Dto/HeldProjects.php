<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Models\Project;

/**
 * The lines about the projects an agent holds, with the project it works in.
 */
final class HeldProjects extends JournalDto
{
    /**
     * @param  list<string>  $lines
     * @param  Option<Project>  $worked
     * @param  Option<string>  $copyId  the copy in a volume it has of that project, none when it has none of its own
     */
    public function __construct(
        public readonly array $lines,
        public readonly Option $worked = new None(),
        public readonly Option $copyId = new None(),
    ) {}
}
