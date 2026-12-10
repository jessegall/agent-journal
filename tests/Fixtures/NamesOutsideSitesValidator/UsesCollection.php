<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamesOutsideSitesValidator;

use Illuminate\Support\Collection;

final class UsesCollection
{
    public function __construct(private Collection $items) {}
}
