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

    private const int SCREENS_PER_MINUTE = 120;

    private const int UNKNOWN_KEYS_PER_MINUTE = 10;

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

    public function test_screens_read_120_times_a_minute_still_leave_starting_a_chat(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        foreach (range(1, self::SCREENS_PER_MINUTE) as $ignored) {
            $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertOk();
        }

        $this->withToken($key)->getJson('/terminal/menus/v1/start')->assertTooManyRequests();
        $this->withToken($key)->postJson('/terminal/sessions', ['command' => 'nothing'])->assertUnprocessable();
    }

    public function test_keys_no_folder_holds_are_counted_by_address_and_refused_first(): void
    {
        $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        foreach (range(1, self::UNKNOWN_KEYS_PER_MINUTE) as $ignored) {
            $this->withToken(str_repeat('0', 64))->getJson('/terminal/menus/v1/start')->assertUnauthorized();
        }

        $this->withToken(str_repeat('0', 64))->getJson('/terminal/menus/v1/start')->assertTooManyRequests();
    }

    public function test_a_screen_with_a_section_the_command_cannot_draw_is_refused_as_not_acceptable(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->withExceptionHandling();

        $response = $this->withToken($key)
            ->withHeader('Journal-Screen-Sections', 'header,list,keys')
            ->getJson('/terminal/menus/v1/start')
            ->assertStatus(406);

        $this->assertSame(['button'], $response->json('missing'));
    }
}
