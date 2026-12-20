<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

use App\Engine\Data\JournalDto;

/**
 * A page on the web a tool found: its title and its address.
 */
final class WebPage extends JournalDto
{
    public function __construct(public readonly string $title, public readonly string $url) {}
}
