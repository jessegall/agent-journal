<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Claude\Driver;

final class Registry
{
    /**
     * @return list<object>
     */
    public function drivers(): array
    {
        return [
            new Driver(),
            new Codex\Driver(),
        ];
    }
}
