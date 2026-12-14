<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Terminals\Http\Controllers\ChooseSettingsMenuController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;

#[Tests(ChooseSettingsMenuController::class)]
final class ChooseSettingsMenuControllerTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SETTINGS = '/terminal/menus/v1/settings';

    public function test_a_changed_model_is_there_when_the_settings_are_opened_again(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $list = $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'model',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'gpt-6.1-terra',
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $again = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame('gpt-6.1-terra', $again->json('values.model'));
    }

    public function test_a_change_is_kept_only_for_the_conversation_of_the_run(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');
        $this->startedChat('second-token', 'second');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $list = $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'effort',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => 'high',
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $this->assertSame('high', $this->withToken('first-token')->getJson(self::SETTINGS)->json('values.effort'));
        $this->assertSame('low', $this->withToken('second-token')->getJson(self::SETTINGS)->json('values.effort'));
    }
}
