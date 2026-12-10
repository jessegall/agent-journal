<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReorderCallArguments;

final class Lamp
{
    public function shine(string $colour, int $level): string
    {
        return $colour.$level;
    }
}

final class Switchboard
{
    public function turnOn(Lamp $lamp): string
    {
        $first = $lamp->shine('red', 3);
        $second = $lamp->shine('blue', 5, 'extra');

        return $first.$second;
    }
}
