<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ShowSettingsMenuController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(ShowSettingsMenuController::class)]
final class ShowSettingsMenuControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SETTINGS = '/terminal/menus/v1/settings';

    public function test_a_running_conversation_shows_its_settings(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame('settings', $settings->json('key'));
        $this->assertSame(['account', 'model', 'effort'], array_column($settings->json('sections.2.items'), 'key'));
        $this->assertSame('gpt-6-luna', $settings->json('values.model'));
    }

    public function test_a_request_without_a_runs_token_is_refused(): void
    {
        $this->actor();
        $this->startedChat();

        $this->withExceptionHandling();

        $this->withToken('no-such-token')->getJson(self::SETTINGS)->assertUnauthorized();
    }
}
