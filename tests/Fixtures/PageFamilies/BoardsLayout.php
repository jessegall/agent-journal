<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use Override;

/**
 * The list of boards.
 */
abstract class BoardsLayout extends ListLayout
{
    #[Override]
    final protected function query(): array
    {
        return ['boards'];
    }
}
