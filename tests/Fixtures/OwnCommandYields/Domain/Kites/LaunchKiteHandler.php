<?php

declare(strict_types=1);

namespace Tests\Fixtures\OwnCommandYields\Domain\Kites;

use App\Engine\Bus\Attributes\Handles;
use Generator;

#[Handles(LaunchKiteCommand::class)]
final readonly class LaunchKiteHandler
{
    public function handle(string $kiteId): Generator
    {
        yield new TieKiteCommand($kiteId);
        yield new KiteLaunched($kiteId);
    }
}

final readonly class LaunchKiteCommand {}

final readonly class TieKiteCommand
{
    public function __construct(public string $kiteId) {}
}

final readonly class KiteLaunched
{
    public function __construct(public string $kiteId) {}
}
