<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use App\Engine\Testing\Attributes\WalkerTest;
use App\Engine\Testing\EngineTestCase;

#[WalkerTest]
final class WalkingTest extends EngineTestCase
{
    public function test_it_runs(): void
    {
        $this->assertTrue(true);
    }
}
