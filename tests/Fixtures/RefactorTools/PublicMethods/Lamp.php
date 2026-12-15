<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\PublicMethods;

final class Lamp
{
    /**
     * The lamp's title.
     */
    protected function title(): string
    {
        return 'Lamp';
    }
}
