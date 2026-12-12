<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Drivers\ClaudeDriver;
use Tests\Fixtures\RefactorTools\MoveClasses\Drivers\CodexDriver;

final class Registry
{
    /**
     * @return list<object>
     */
    public function drivers(): array
    {
        return [
            new ClaudeDriver(),
            new CodexDriver(),
        ];
    }
}
