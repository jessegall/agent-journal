<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

#[WalkerTest]
final class WalkingTest extends EngineTestCase
{
    public function test_it_runs(): void
    {
        $this->assertTrue(true);
    }
}
