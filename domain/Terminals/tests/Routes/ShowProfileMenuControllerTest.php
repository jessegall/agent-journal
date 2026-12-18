<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Terminals\Http\Controllers\ShowProfileMenuController;
use Domain\Terminals\Tests\Concerns\LinksFolders;

#[Tests(ShowProfileMenuController::class)]
final class ShowProfileMenuControllerTest extends EngineTestCase
{
    use LinksFolders;

    /**
     * The profiles.
     */
    private const string PROFILES = '/terminal/menus/v1/profiles';

    /**
     * The token.
     */
    private const string TOKEN = 'a-terminal-token';

    public function test_a_profile_leads_to_the_start_screen_with_its_program_and_model_chosen(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $profile = $this->codexProfile();

        $tab = $this->withToken($key)->getJson(self::PROFILES)->assertOk();
        $actions = array_column($tab->json('sections.2.items'), 'onSelect', 'key');

        $start = $this->withToken($key)->getJson($actions[$profile->id]['values']['address'])->assertOk();
        $lines = array_column($start->json('sections.1.items'), 'line', 'key');

        $this->assertSame('start', $start->json('key'));
        $this->assertSame('codex', $start->json('values.program'));
        $this->assertSame('gpt-6.1-terra', $start->json('values.model'));
        $this->assertSame($profile->id, $start->json('values.tab-profiles'));
        $this->assertSame('Grace', $lines['profiles']);
    }

    public function test_a_chat_started_with_a_chosen_profile_puts_its_agent_on_it(): void
    {
        $key = $this->linkedFolderKey($this->actor());
        $profile = $this->codexProfile();

        $this->startChat($key, ['tab-profiles' => $profile->id]);

        $run = DriverRun::query()->withToken(self::TOKEN)->firstOrFail();

        $this->assertTrue(Profile::query()->forAgent($run->actor_id)->whereKey($profile->id)->exists());
    }

    public function test_a_chat_started_with_a_profile_that_is_gone_starts_without_one(): void
    {
        $key = $this->linkedFolderKey($this->actor());

        $this->startChat($key, ['tab-profiles' => '01k00000000000000000000000']);

        $run = DriverRun::query()->withToken(self::TOKEN)->firstOrFail();

        $this->assertFalse(Profile::query()->forAgent($run->actor_id)->exists());
    }

    public function test_a_key_no_folder_holds_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->withToken(str_repeat('0', 64))->getJson(self::PROFILES)->assertUnauthorized();
    }

    /**
     * A profile for an agent on Codex.
     */
    private function codexProfile(): ProfileResource
    {
        $data = CreateProfileData::from([
            'name' => 'Grace',
            'program' => CodexAccountProvider::KEY,
            'model' => 'gpt-6.1-terra',
            'brief' => 'Reviews changes.',
        ]);

        return $this->dispatch(new CreateProfileCommand($data));
    }

    /**
     * Starts a chat from the folder with what was chosen on the tabs.
     *
     * @param  string  $key
     * @param  array<string, string>  $tabChoices
     */
    private function startChat(string $key, array $tabChoices): void
    {
        $chat = [
            'command' => 'codex',
            'name' => 'Ada',
            'model' => 'gpt-6.1-terra',
            'effort' => 'low',
            'token_digest' => DriverRun::hashOf(self::TOKEN),
            'start' => 'a1b2c3',
            ...$tabChoices,
        ];

        $this->withToken($key)->postJson('/terminal/sessions', $chat)->assertOk();
    }
}
