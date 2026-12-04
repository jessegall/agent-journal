<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\Names;

/**
 * A class named for what will be done with it, holding a yes or no that is no question, a getter, a forbidden word
 * and a parameter named only by.
 */
final class PartToSpawn
{
    public bool $retired = false;

    public function getStep(): string
    {
        return 'step';
    }

    public function underway(): string
    {
        return 'step';
    }

    public function close(string $by): string
    {
        return $by;
    }
}
