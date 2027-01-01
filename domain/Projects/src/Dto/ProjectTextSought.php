<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a search asks of the text of the files.
 */
final class ProjectTextSought extends JournalDto
{
    /**
     * @param  string  $query
     * @param  Option<string>  $folder
     * @param  Option<string>  $cursor
     * @param  bool  $matchCase
     * @param  bool  $wholeWords
     * @param  bool  $withBuilt
     * @param  Option<string>  $ending  how the names of the files end
     */
    public function __construct(
        public readonly string $query,
        public readonly Option $folder = new None(),
        public readonly Option $cursor = new None(),
        public readonly bool $matchCase = false,
        public readonly bool $wholeWords = false,
        public readonly bool $withBuilt = false,
        public readonly Option $ending = new None(),
    ) {}
}
