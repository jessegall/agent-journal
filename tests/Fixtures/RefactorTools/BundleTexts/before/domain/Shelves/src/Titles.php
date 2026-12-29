<?php

declare(strict_types=1);

namespace Library\Shelves;

final class Titles
{
    public function of(string $state): string
    {
        return __("library_shelves.loan.{$state}");
    }
}
