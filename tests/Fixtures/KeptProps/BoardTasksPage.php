<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptProp;

/**
 * The tasks of the board.
 */
final class BoardTasksPage extends BoardPageLayout
{
    /**
     * @var list<string>
     */
    #[KeptProp('board')]
    public array $tasks = [];
}
