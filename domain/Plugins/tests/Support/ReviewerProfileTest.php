<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Effort;
use App\Drivers\Claude\Model;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\PromptDelivery;
use App\Engine\Projects\WorkingFolderReader;
use App\Engine\Sessions\SessionRunner;
use App\Engine\Sessions\SessionSettings;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Support\ReviewerProfile;
use Domain\Profiles\Contracts\ProfilesApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Dto\RecordedLine;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(ReviewerProfile::class)]
final class ReviewerProfileTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string WITHOUT_WEB = '--disallowedTools=WebFetch,WebSearch';

    public function test_it_reads_files_and_opens_no_web_page_with_either_driver(): void
    {
        $agent = $this->reviewer();

        $this->assertSame(HookDecision::Neutral, $this->decisionOn(new ClaudeAccountProvider(), 'Read', $agent));

        foreach (['WebFetch', 'WebSearch'] as $toolName) {
            $this->assertSame(HookDecision::Deny, $this->decisionOn(new ClaudeAccountProvider(), $toolName, $agent));
        }

        foreach (['web_search', 'webrun'] as $toolName) {
            $this->assertSame(HookDecision::Deny, $this->decisionOn(new CodexAccountProvider(), $toolName, $agent));
        }
    }

    public function test_its_driver_starts_without_the_tools_that_open_web_pages(): void
    {
        $recording = $this->recordingWithoutWeb();

        $this->app->instance(DriverLauncher::class, $recording);

        $folder = WorkingFolderReader::SCRATCH_FOLDER;
        $settings = new SessionSettings(StreamJsonDriver::class, $this->accountId(), Model::Haiku, Effort::Low, $folder, 'chat');

        $this->app->make(SessionRunner::class)->request(
            $this->reviewer(),
            $settings,
            'Reply with exactly the word: apple',
            PromptDelivery::unfollowed(),
        );

        $this->assertContains(self::WITHOUT_WEB, $recording->starts[0]->arguments);
    }

    /**
     * A recorded turn of Claude, started with the argument that takes away its tools for the web.
     */
    private function recordingWithoutWeb(): RecordedDriver
    {
        $recorded = (string) file_get_contents(base_path('tests/Recordings/Drivers/claude-stream-json-effort-low.jsonl'));
        $entries = array_filter(explode("\n", $recorded));
        $start = json_decode($entries[0], true);

        $start['line'] = str_replace('"--setting-sources"', '"'.self::WITHOUT_WEB.'", "--setting-sources"', $start['line']);

        $entries[0] = json_encode($start, JSON_THROW_ON_ERROR);

        return new RecordedDriver(array_values(array_map(RecordedLine::ofJson(...), $entries)));
    }

    /**
     * A new agent on the profile.
     */
    private function reviewer(): Actor
    {
        $agent = $this->agentActor();
        $model = new CodexAccountProvider()->models()->everyday()->key();

        $this->domain(ProfilesApi::class)->addHiddenAgent(
            $agent->actorId(),
            new ReviewerProfile(),
            new CodexAccountProvider(),
            $model,
            'low',
        );

        return $agent;
    }

    /**
     * What the journal decides when the agent calls the tool of a driver of the provider.
     */
    private function decisionOn(AccountProvider $provider, string $toolName, Actor $agent): HookDecision
    {
        $call = $this->app->make($provider->hookProtocol())->callOf([
            'hook_event_name' => 'PreToolUse',
            'tool_name' => $toolName,
        ]);

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call))->decision;
    }
}
