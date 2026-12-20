<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptProp;

/**
 * One board beside the list, with the pages that open over it.
 */
abstract class BoardPageLayout extends BoardsLayout
{
    use HasMembers;

    #[KeptProp('board')]
    public string $header = 'board';

    public string $tab = 'board';
}
