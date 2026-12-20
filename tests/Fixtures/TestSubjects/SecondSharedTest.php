<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Illuminate\Support\Collection;

#[EngineTest(Collection::class)]
final class SecondSharedTest extends EngineTestCase
{
    public function test_it_runs(): void
    {
        $this->assertTrue(true);
    }
}
