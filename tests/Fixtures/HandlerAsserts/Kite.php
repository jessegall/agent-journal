<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAsserts;

final class Kite
{
    public function assertTied(): void {}

    public static function assertLaunchable(Wind $wind): void {}

    public function fly(Wind $wind): void
    {
        $this->assertTied();
    }
}
