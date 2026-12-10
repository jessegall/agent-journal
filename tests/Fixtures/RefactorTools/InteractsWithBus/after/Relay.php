<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InteractsWithBus;

use App\Bus\Child;
use App\Bus\Concerns\InteractsWithBus;

/**
 * A handler that runs children by the static form, in two methods it can rewrite and one static method it cannot.
 */
final class Relay
{
    use InteractsWithBus;
    public function send(): mixed
    {
        return $this->child(new Ping());
    }

    public function ask(): mixed
    {
        return $this->childResult(new Ping());
    }

    public static function fixed(): mixed
    {
        return Child::run(new Ping());
    }
}
