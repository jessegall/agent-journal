<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The line above the folders that match, with those folders or why the search failed.
 */
final readonly class FoundFolders
{
    /**
     * @param  string  $label
     * @param  list<string>  $folders
     * @param  Option<string>  $failure
     */
    public function __construct(
        public string $label,
        public array $folders = [],
        public Option $failure = new None(),
    ) {}
}
