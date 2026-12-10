<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InteractsWithBus;

use App\Bus\Child;

/**
 * A handler that runs children by the static form, in two methods it can rewrite and one static method it cannot.
 */
final class Relay
{
    public function send(): mixed
    {
        return Child::run(new Ping());
    }

    public function ask(): mixed
    {
        return Child::result(new Ping());
    }

    public static function fixed(): mixed
    {
        return Child::run(new Ping());
    }
}
