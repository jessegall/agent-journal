<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Support;

use Illuminate\Support\Facades\File;

/**
 * Reads the one file both sides are proven against.
 */
trait ReadsSignedFixture
{
    /**
     * @return array<string, mixed>
     */
    private function signedFixture(): array
    {
        return File::json(base_path('rust/wire/tests/fixtures/signed.json'));
    }
}
