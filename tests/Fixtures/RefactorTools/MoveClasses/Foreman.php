<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Docks;

final class Foreman
{
    /**
     * @return list<class-string>
     */
    public function machines(): array
    {
        return [
            Docks\Crane::class,
            Docks\Winch::class,
        ];
    }
}
