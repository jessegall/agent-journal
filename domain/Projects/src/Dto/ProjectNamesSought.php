<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a search asks of the names of the files.
 */
final class ProjectNamesSought extends JournalDto
{
    /**
     * @param  string  $query
     * @param  list<string>  $recent
     * @param  Option<string>  $folder
     * @param  Option<string>  $near
     * @param  Option<string>  $cursor
     * @param  bool  $withBuilt
     * @param  bool  $again
     */
    public function __construct(
        public readonly string $query,
        public readonly array $recent = [],
        public readonly Option $folder = new None(),
        public readonly Option $near = new None(),
        public readonly Option $cursor = new None(),
        public readonly bool $withBuilt = false,
        public readonly bool $again = false,
    ) {}
}
