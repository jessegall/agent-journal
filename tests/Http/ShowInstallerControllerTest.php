<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\ShowInstallerController;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowInstallerController::class)]
final class ShowInstallerControllerTest extends EngineTestCase
{
    public function test_a_code_nobody_knows_gives_a_script_that_only_says_so(): void
    {
        $response = $this->get('/install/000000000000')->assertOk();

        $result = Process::input($response->getContent())->run(['sh']);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame(__('core.installer.expired')."\n", $result->errorOutput());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_an_address_that_is_no_code_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/install/anything')->assertNotFound();
    }
}
