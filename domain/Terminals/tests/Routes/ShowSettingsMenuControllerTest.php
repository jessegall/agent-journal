<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Terminals\Http\Controllers\ShowSettingsMenuController;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowSettingsMenuController::class)]
final class ShowSettingsMenuControllerTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsTerminalChats;

    private const string SETTINGS = '/terminal/menus/v1/settings';

    public function test_a_running_conversation_shows_its_settings(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame('settings', $settings->json('key'));

        $actual = array_column($settings->json('sections.1.items'), 'key');

        $this->assertSame(['account', 'model', 'effort', 'wake'], $actual);

        $this->assertSame('gpt-6-luna', $settings->json('values.model'));
    }

    #[WritesRecords('an agent on an account of another provider, from before accounts were kept apart')]
    public function test_an_account_that_is_not_offered_any_more_gets_no_row(): void
    {
        $this->actor();

        $run = $this->startedChat('first-token', 'first');

        $accountId = $this->heldAccount(new ClaudeAccountProvider(), 'Other');

        Agent::query()->forActorIds([$run->actorId])->toBase()->update(['account_id' => $accountId]);

        $settings = $this->withToken('first-token')->getJson(self::SETTINGS)->assertOk();

        $this->assertSame(['model', 'effort', 'wake'], array_column($settings->json('sections.1.items'), 'key'));
    }

    public function test_the_working_notice_shows_while_a_turn_runs_and_not_once_it_stopped(): void
    {
        $this->actor();

        $run = $this->startedChat('first-token', 'first');

        $promptCall = new HookCall(
            'UserPromptSubmit',
            ['prompt' => 'Go on.'],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $stopCall = new HookCall('Stop', ['last_assistant_message' => 'I went on.'], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new ReceiveHookCallCommand($run->id, $promptCall));

        $working = $this->withToken('first-token')->getJson(self::SETTINGS);

        $this->dispatch(new ReceiveHookCallCommand($run->id, $stopCall));

        $idle = $this->withToken('first-token')->getJson(self::SETTINGS);

        $this->assertSame('progress', $working->json('sections.1.type'));
        $this->assertSame('list', $idle->json('sections.1.type'));
    }

    public function test_the_settings_name_the_terminals_switch_key_and_none_when_switching_is_off(): void
    {
        $this->actor();

        $this->startedChat('first-token', 'first');

        $withF5 = $this->withToken('first-token')->withHeader('Journal-Switch-Key', 'F5')->getJson(self::SETTINGS);
        $withOff = $this->withToken('first-token')->withHeader('Journal-Switch-Key', 'off')->getJson(self::SETTINGS);

        $this->assertSame(['Enter', 'F5', 'Esc'], array_column($withF5->json('sections.3.keys'), 'key'));
        $this->assertSame(['Enter', 'Esc'], array_column($withOff->json('sections.3.keys'), 'key'));
    }

    public function test_a_request_without_a_runs_token_is_refused(): void
    {
        $this->actor();
        $this->startedChat();

        $this->withExceptionHandling();

        $this->withToken('no-such-token')->getJson(self::SETTINGS)->assertUnauthorized();
    }
}
