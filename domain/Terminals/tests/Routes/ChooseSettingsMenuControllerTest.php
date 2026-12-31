<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Drivers\Enums\DeliveryMethod;
use Domain\Core\Agents\Models\Agent;
use Domain\Terminals\Http\Controllers\ChooseSettingsMenuController;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseSettingsMenuController::class)]
final class ChooseSettingsMenuControllerTest extends EngineTestCase
{
    use SignsInOnMachines;
    use StartsTerminalChats;

    private const string SETTINGS = '/terminal/menus/v1/settings';

    /**
     * The token the driver of the Claude chat calls with.
     */
    private const string CLAUDE_TOKEN = 'a-terminal-token';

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

    public function test_a_chosen_way_to_wake_the_driver_is_kept_on_the_owners_local_account(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame(DeliveryMethod::Queue->value, $settings->json('values.wake'));

        $list = $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'wake',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => DeliveryMethod::Typing->value,
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $again = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame(DeliveryMethod::Typing->value, $again->json('values.wake'));
        $this->assertDatabaseHas('accounts', ['delivery_method' => DeliveryMethod::Typing->value]);
    }

    public function test_a_way_the_driver_cannot_be_woken_is_refused(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $list = $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'wake',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withExceptionHandling();

        $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => DeliveryMethod::Channel->value,
            'values' => $list->json('values'),
        ])->assertUnprocessable();
    }

    public function test_typing_is_refused_from_a_terminal_that_cannot_type(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $cannotType = ['Journal-Typing' => 'no'];
        $settings = $this->withToken('first-token')->withHeaders($cannotType)->getJson(self::SETTINGS)->assertOk();

        $list = $this->withToken('first-token')->withHeaders($cannotType)->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'wake',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withExceptionHandling();

        $this->withToken('first-token')->withHeaders($cannotType)->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => DeliveryMethod::Typing->value,
            'values' => $list->json('values'),
        ])->assertUnprocessable();
    }

    public function test_a_kept_typing_shows_the_way_that_works_on_a_terminal_that_cannot_type(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $list = $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'wake',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->withToken('first-token')->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => DeliveryMethod::Typing->value,
            'values' => $list->json('values'),
        ])->assertSuccessful();

        $elsewhere = $this->withToken('first-token')
            ->withHeaders(['Journal-Typing' => 'no'])
            ->getJson(self::SETTINGS)
            ->assertOk();

        $this->assertSame(DeliveryMethod::Queue->value, $elsewhere->json('values.wake'));
    }

    public function test_a_chosen_account_shows_at_once_and_the_old_one_takes_the_change_back(): void
    {
        $this->actor();

        $accountId = $this->claudeAccount('Work');

        $this->startedClaudeChat();

        $agent = Agent::query()->sole();

        $this->chooseAccount($accountId);

        $this->assertSame($accountId, $this->withToken(self::CLAUDE_TOKEN)->getJson(self::SETTINGS)->json('values.account'));
        $this->assertSame($agent->account_id, $agent->fresh()->account_id);

        $this->chooseAccount($agent->account_id);

        $this->assertTrue($agent->fresh()->next_choice->isEmpty());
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

    /**
     * Chooses the account on the settings of the Claude chat, as its terminal does.
     */
    private function chooseAccount(string $accountId): void
    {
        $settings = $this->withToken(self::CLAUDE_TOKEN)->getJson(self::SETTINGS)->assertOk();

        $list = $this->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'settings',
            'button' => 'account',
            'values' => $settings->json('values'),
        ])->assertSuccessful();

        $this->postJson(self::SETTINGS, [
            'version' => '1',
            'screen' => 'start-choice',
            'button' => $accountId,
            'values' => $list->json('values'),
        ])->assertSuccessful();
    }
}
