<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Drivers;

use App\Agents\Inputs\SkillLoaded;
use App\Deprecated\Drivers\Claude\ClaudeAdapter;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\GuardedCall;
use App\Deprecated\Drivers\Hooks\NativeHookObservation;
use App\Deprecated\Drivers\Hooks\UnguardedCall;
use App\Deprecated\Skills\Enums\ReadEvidence;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Claude Code's Skill tool loads a skill the journal handed the session: the call runs unjudged, and once it finished
 * the adapter reports the skill as read whole, on the hook payloads recorded from the real program.
 */
#[TestsMachinery(ClaudeAdapter::class)]
final class ClaudeAdapterSkillLoadTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_skill_tool_runs_unjudged_as_it_starts_no_agent(): void
    {
        $call = $this->adapter()->callFor($this->recorded('skill load'), $this->hook());

        $this->assertInstanceOf(UnguardedCall::class, $call);
    }

    public function test_the_unjudged_call_keeps_its_recorded_tool_correlation_separate_from_hook_identity(): void
    {
        $payload = $this->recorded('skill load');
        $identity = $this->hook();
        $observation = NativeHookObservation::fromPayload($this->adapter()::hookProtocol(), $identity, $payload);

        $this->assertSame($identity, $observation->identity());
        $this->assertIsString($observation->toolUseId);
        $this->assertSame($payload->toolUseId, $observation->toolUseId);
        $this->assertSame($payload->toolInput, $observation->arguments);
        $this->assertFalse($this->adapter()->callFor($payload, $identity)->walksStack());
    }

    public function test_a_skill_it_loaded_is_reported_as_read_whole(): void
    {
        $call = $this->adapter()->callFor($this->recorded('skill loaded'), $this->hook());

        $this->assertInstanceOf(GuardedCall::class, $call);
        $this->assertEquals(new SkillLoaded($this->hook(), 'journal-plans', ReadEvidence::ClaudeSkillTool), $call->input);
    }

    private function adapter(): ClaudeAdapter
    {
        return $this->app->make(ClaudeAdapter::class);
    }

    private function recorded(string $name): HookPayload
    {
        return ProgramFixture::load('ClaudeCode')->payload($name);
    }

    private function hook(): HookIdentity
    {
        return new HookIdentity('agent-1', 'session-1', 'call-1', 'digest-1');
    }
}
