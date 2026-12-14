<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ShowStartMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(ShowStartMenuController::class)]
final class ShowStartMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    public function test_a_linked_folder_gets_its_projects_start_screen_which_no_cache_keeps(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame('Journal', $response->json('sections.0.line'));
        $this->assertSame(['header', 'list', 'button', 'keys'], array_column($response->json('sections'), 'type'));
        $this->assertSame(['program', 'account', 'model', 'effort', 'folder'], array_column($response->json('sections.1.items'), 'key'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_request_without_a_folder_key_is_refused(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $this->getJson('/terminal/menus/v1/start')->assertUnauthorized();
    }
}
