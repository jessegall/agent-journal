<?php

declare(strict_types=1);

namespace App\Notes\Contracts;

interface ListedTitle
{
    public function titles(): array;
}
