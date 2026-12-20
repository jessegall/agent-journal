<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\KeptValue;
use Override;

/**
 * The list every list page extends, which leaves open what it lists.
 */
abstract class ListLayout extends PageObject
{
    /**
     * @var list<string>
     */
    #[KeptValue]
    public array $results = [];

    public string $frame = 'list';

    #[Override]
    public function component(): string
    {
        return 'list/Index';
    }

    /**
     * The records the page lists.
     *
     * @return list<string>
     */
    abstract protected function query(): array;
}
