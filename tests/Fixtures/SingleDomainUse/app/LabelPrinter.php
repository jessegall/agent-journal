<?php

declare(strict_types=1);

namespace Tests\Fixtures\SingleDomainUse\App;

/**
 * A general class that only Shelves uses today.
 */
final class LabelPrinter
{
    public function __construct(public LabelPlace $place) {}
}
