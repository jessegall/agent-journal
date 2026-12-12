<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\States\ProfileRootState;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use PhpOption\None;

#[Tests(ProfileRootState::class)]
final class ProfileRootStateTest extends EngineTestCase
{
    use SeedsProfiles;

    private Actor $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->agent = $this->agentActor();
    }

    public function test_an_agent_without_a_profile_or_without_limits_uses_everything(): void
    {
        $withoutProfile = $this->request('Edit', ToolType::Write, ['src/Task.php']);
        $this->limitTo([]);

        $withoutLimits = $this->request('Edit', ToolType::Write, ['src/Task.php']);

        $this->assertSame([
            HookDecision::Neutral,
            HookDecision::Neutral,
        ], [
            $withoutProfile->decision,
            $withoutLimits->decision,
        ]);
    }

    public function test_a_tool_outside_the_profile_is_refused_and_the_others_go_on(): void
    {
        $this->limitTo(['tools' => ['read', 'write']]);

        $shell = $this->request('Bash', ToolType::Shell);

        $this->assertSame(HookDecision::Deny, $shell->decision);
        $this->assertStringContainsString(ToolType::Shell->label(), $shell->reason->get());
        $this->assertSame(HookDecision::Neutral, $this->request('Read', ToolType::Read)->decision);
    }

    public function test_only_the_named_journal_tools_and_those_for_talking_are_allowed(): void
    {
        $this->limitTo(['journalTools' => ['scripts_update']]);

        $decisions = array_map(
            fn (string $name): HookDecision => $this->request("mcp__journal__{$name}", ToolType::Journal)->decision,
            ['scripts_update', 'messages_create', 'tasks_create'],
        );

        $this->assertSame([HookDecision::Neutral, HookDecision::Neutral, HookDecision::Deny], $decisions);
    }

    public function test_starting_a_process_counts_as_the_shell(): void
    {
        $this->limitTo(['tools' => ['read'], 'journalTools' => ['processes_start']]);

        $this->assertSame(HookDecision::Deny, $this->request('mcp__journal__processes_start', ToolType::Journal)->decision);
    }

    public function test_a_file_outside_the_folders_is_refused_by_name(): void
    {
        $this->limitTo(['folders' => ['docs/', './domain/Scripts']]);

        $inside = $this->request('Edit', ToolType::Write, ['docs/notes.md', 'domain/Scripts/src/Script.php']);
        $beside = $this->request('Edit', ToolType::Write, ['docs/notes.md', 'domain/ScriptsOther/Script.php']);

        $this->assertSame(HookDecision::Neutral, $inside->decision);
        $this->assertSame(HookDecision::Deny, $beside->decision);
        $this->assertStringContainsString('domain/ScriptsOther/Script.php', $beside->reason->get());
    }

    public function test_a_changed_profile_counts_from_the_next_tool(): void
    {
        $profileId = $this->limitTo(['tools' => ['read']]);
        $before = $this->request('Bash', ToolType::Shell);

        $this->dispatch(new UpdateProfileCommand($profileId, UpdateProfileData::from(['access' => ['tools' => [
            'read',
            'shell',
        ]]])));

        $after = $this->request('Bash', ToolType::Shell);

        $this->assertSame([HookDecision::Deny, HookDecision::Neutral], [$before->decision, $after->decision]);
    }

    /**
     * Puts the agent on a new profile with the access, and gives the profile's id.
     *
     * @param  array<string, list<string>>  $access
     * @return string
     */
    private function limitTo(array $access): string
    {
        $profile = $this->profile(['access' => $access]);
        $this->dispatch(new AddProfileAgentCommand($profile->id, $this->agent->getKey()));

        return $profile->id;
    }

    /**
     * What the agent's stack answers as its program asks to use the tool.
     *
     * @param  list<string>  $files
     * @return HookResponse
     */
    private function request(string $toolName, ToolType $type, array $files = []): HookResponse
    {
        $call = new HookCall('PreToolUse', $toolName, None::create(), [], $type, None::create(), $files);

        return $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call));
    }
}
