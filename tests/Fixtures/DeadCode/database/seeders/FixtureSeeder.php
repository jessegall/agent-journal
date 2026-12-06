<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Supported;

final class FixtureSeeder
{
    public function run(Supported $supported): void
    {
        $supported->seededMethod();
    }
}
