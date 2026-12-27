<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Settings\InstallationId;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstallationId::class)]
final class InstallationIdTest extends EngineTestCase
{
    public function test_the_installation_keeps_one_id(): void
    {
        $id = $this->app->make(InstallationId::class)->value();

        $this->assertTrue(Str::isUlid($id));
        $this->assertSame($id, $this->app->make(InstallationId::class)->value());
    }
}
