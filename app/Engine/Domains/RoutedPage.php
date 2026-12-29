<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Data\JournalDto;

/**
 * A page as an address names it: the name of its route and the values of the address, those of its query among them.
 */
final class RoutedPage extends JournalDto
{
    /**
     * @param  string  $routeName
     * @param  array<string, string>  $parameters  by their names
     */
    public function __construct(
        public readonly string $routeName,
        public readonly array $parameters = [],
    ) {}
}
