<?php

declare(strict_types=1);

namespace App\Notes\Contracts;

interface ListedTitles
{
    public function titles(): array;
}
