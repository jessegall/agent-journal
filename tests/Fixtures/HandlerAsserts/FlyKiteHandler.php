<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerAsserts;

use App\Engine\Bus\Attributes\Handles;

#[Handles(FlyKiteHandler::class)]
final readonly class FlyKiteHandler
{
    public function handle(Kite $kite, Wind $wind): void
    {
        $kite->assertTied();
        Kite::assertLaunchable($wind);
        $kite->fly($wind);
    }
}
