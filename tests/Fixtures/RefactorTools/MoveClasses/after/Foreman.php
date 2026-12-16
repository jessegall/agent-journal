<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Docks;
use Tests\Fixtures\RefactorTools\MoveClasses\Yard\Crane;

final class Foreman
{
    /**
     * @return list<class-string>
     */
    public function machines(): array
    {
        return [
            Crane::class,
            Docks\Ropes\Winch::class,
        ];
    }
}
