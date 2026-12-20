<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptValue;

/**
 * One board beside the list, with the pages that open over it.
 */
abstract class BoardPageLayout extends BoardsLayout
{
    use HasMembers;

    #[KeptValue('board')]
    public string $header = 'board';

    public string $tab = 'board';
}
