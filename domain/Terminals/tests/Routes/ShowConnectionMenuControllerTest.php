<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\ShowConnectionMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowConnectionMenuController::class)]
final class ShowConnectionMenuControllerTest extends EngineTestCase
{
    use LinksFolders;
    use SeedsAccounts;

    private const string CONNECTION = '/terminal/menus/v1/connection';

    public function test_the_tab_shows_what_the_folder_is_connected_to_and_the_ways_to_connect_a_project(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $screen = $this->withToken($key)->getJson(self::CONNECTION)->assertOk();
        $connected = array_column($screen->json('sections.2.items'), 'line', 'key');

        $this->assertSame('connection', $screen->json('sections.1.openKey'));
        $this->assertContains('connection', array_column($screen->json('sections.1.tabItems'), 'key'));
        $this->assertStringContainsString('Journal', $screen->json('sections.0.line'));
        $this->assertSame('/Users/someone/journal', $connected['folder']);

        $actual = array_column($screen->json('sections.4.items'), 'key');

        $this->assertSame(['connect-new', 'connect-folder'], $actual);

        $this->assertSame(route('setup.connect.new'), $screen->json('sections.4.items.0.onSelect.values.address'));
        $this->assertSame(route('setup.connect.folder'), $screen->json('sections.4.items.1.onSelect.values.address'));
    }

    public function test_the_tab_shows_only_the_drivers_the_user_has(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->assertSame(['folder'], $this->connectedKeys($key));

        $this->codexAccount('Work');

        $this->assertSame(['folder', 'driver-codex'], $this->connectedKeys($key));

        $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->assertSame(['folder', 'driver-claude', 'driver-codex'], $this->connectedKeys($key));
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken(str_repeat('0', 64))->getJson(self::CONNECTION)->assertUnauthorized();
    }

    /**
     * The keys of the lines on what the folder is connected to.
     *
     * @return list<string>
     */
    private function connectedKeys(string $key): array
    {
        return array_column($this->withToken($key)->getJson(self::CONNECTION)->json('sections.2.items'), 'key');
    }
}
