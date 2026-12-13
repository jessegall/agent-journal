<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Settings\InstallationId;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Str;

#[EngineTest(InstallationId::class)]
final class InstallationIdTest extends EngineTestCase
{
    public function test_the_installation_keeps_one_id(): void
    {
        $id = $this->app->make(InstallationId::class)->value();

        $this->assertTrue(Str::isUlid($id));
        $this->assertSame($id, $this->app->make(InstallationId::class)->value());
    }
}
