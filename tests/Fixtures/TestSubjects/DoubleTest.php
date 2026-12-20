<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use Tests\Support\Attributes\EngineTest;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

#[Tests(Str::class)]
#[EngineTest(Arr::class)]
final class DoubleTest extends EngineTestCase
{
    public function test_it_runs(): void
    {
        $this->assertTrue(true);
    }
}
