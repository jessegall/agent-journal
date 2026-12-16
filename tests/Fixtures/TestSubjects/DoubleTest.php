<?php

declare(strict_types=1);

namespace Tests\Fixtures\TestSubjects;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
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
