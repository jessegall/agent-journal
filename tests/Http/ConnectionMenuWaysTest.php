<?php

declare(strict_types=1);

namespace Tests\Http;

use Domain\Terminals\Menus\ConnectionMenuReader;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ConnectionMenuReader::class)]
final class ConnectionMenuWaysTest extends EngineTestCase
{
    use LinksFolders;

    public function test_a_folder_also_connects_to_a_project_of_an_account_of_integrations(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $screen = $this->withToken($key)->getJson('/terminal/menus/v1/connection')->assertOk();
        $ways = array_column($screen->json('sections.4.items'), 'key');

        $this->assertSame(['connect-new', 'connect-folder', 'connect-github'], $ways);
    }
}
