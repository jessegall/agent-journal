<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptProps;

use App\Http\Screens\Attributes\KeptValue;

/**
 * The tasks of the board.
 */
final class BoardTasksPage extends BoardPageLayout
{
    /**
     * @var list<string>
     */
    #[KeptValue('board')]
    public array $tasks = [];
}
