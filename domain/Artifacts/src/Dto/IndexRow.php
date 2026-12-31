<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One row of screens of an index, with its title, its note and the names of its screens.
 */
final readonly class IndexRow
{
    /**
     * @param  list<string>  $screens
     * @param  Option<string>  $title
     * @param  Option<string>  $note
     */
    public function __construct(
        public array $screens,
        public Option $title = new None(),
        public Option $note = new None(),
    ) {}
}
