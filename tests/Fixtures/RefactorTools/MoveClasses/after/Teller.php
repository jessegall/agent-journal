<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses;

use Tests\Fixtures\RefactorTools\MoveClasses\Books\Vault;
final class Teller
{
    public function open(Vault $vault): int
    {
        return $vault->size();
    }
}
