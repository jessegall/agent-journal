<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleDigestController;
use Domain\Terminals\TerminalBundle;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(ShowTerminalBundleDigestController::class)]
final class ShowTerminalBundleDigestControllerTest extends EngineTestCase
{
    use LinksFolders;

    public function test_a_folder_linked_before_the_installed_client_gets_the_bundle_s_digest(): void
    {
        $key = $this->servedFolderKey($this->actor());

        $digest = $this->app->make(TerminalBundle::class)->digest();

        $this->withToken($key)->getJson('/terminal/bundle')->assertOk()->assertExactJson(['digest' => $digest]);
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $this->withToken(str_repeat('0', 64))->getJson('/terminal/bundle')->assertUnauthorized();
    }

    public function test_a_folder_that_runs_the_installed_client_gets_no_launcher_from_the_journal(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $this->withToken($key)->getJson('/terminal/bundle')->assertUnauthorized();
    }
}
