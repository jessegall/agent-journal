<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The number behind a page of the side navigation, which shows nothing when it is 0.
 */
final class NavigationCount extends JournalDto
{
    /**
     * @param  int  $count
     * @param  bool  $waitsOnViewer  whether it counts what waits on the viewer, which shows in colour
     * @param  Option<string>  $hint  what the number means in words, shown on hover and read aloud
     */
    public function __construct(
        public readonly int $count,
        public readonly bool $waitsOnViewer = false,
        public readonly Option $hint = new None(),
    ) {}
}
