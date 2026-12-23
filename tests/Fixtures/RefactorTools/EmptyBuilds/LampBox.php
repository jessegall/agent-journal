<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\EmptyBuilds;

final class LampBox
{
    /**
     * @param  list<string>  $lamps
     */
    public static function from(array $lamps): int
    {
        return count($lamps);
    }
}
