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

    public function test_a_linked_folder_gets_its_start_screen_as_sections(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $response = $this->withToken($key)->getJson('/terminal/menus/start')->assertOk();

        $this->assertSame('start', $response->json('key'));
        $this->assertSame(['header', 'list', 'button', 'keys'], array_column($response->json('sections'), 'type'));
        $this->assertSame(['program', 'model', 'effort'], array_column($response->json('sections.1.items'), 'key'));
    }
}
