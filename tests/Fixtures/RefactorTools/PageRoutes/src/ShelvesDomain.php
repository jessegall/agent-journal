<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PageRoutes\src;

use Countable;
use Override;

final readonly class ShelvesDomain implements Countable
{
    #[Override]
    public function count(): int
    {
        return 1;
    }

    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }
}
