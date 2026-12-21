<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Instructions;

use App\Engine\Instructions\InstructionComposer;
use Domain\Core\Agents\Models\Agent;
use Domain\Delegation\Instructions\SubagentInstructionFilter;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SubagentInstructionFilter::class)]
final class SubagentInstructionFilterTest extends EngineTestCase
{
    use SeedsNativeHosts;

    /**
     * The line over the piece that says how to dispatch.
     */
    private const string DISPATCH_PIECE = '=== dispatch ===';

    /**
     * The line over the piece that says how to choose the model of a subagent.
     */
    private const string MODEL_PIECE = '=== choosing-a-model ===';

    public function test_a_main_agent_reads_how_to_choose_the_model_of_a_subagent(): void
    {
        $this->assertStringContainsString(self::MODEL_PIECE, $this->instructionsOnProfile(true));
    }

    public function test_an_agent_that_starts_no_subagents_reads_nothing_of_choosing_their_model(): void
    {
        $this->assertStringNotContainsString(self::MODEL_PIECE, $this->instructionsOnProfile(false));
    }

    public function test_a_subagent_reads_how_to_dispatch_but_not_how_to_choose_a_model(): void
    {
        $this->actor();

        $host = $this->host();
        $child = Agent::factory()->create(['parent_id' => $host->id])->asResource();
        $text = $this->app->make(InstructionComposer::class)->textFor($child);

        $this->assertStringContainsString(self::DISPATCH_PIECE, $text);
        $this->assertStringNotContainsString(self::MODEL_PIECE, $text);
    }

    public function test_an_agent_whose_profile_allows_subagents_reads_how_to_dispatch(): void
    {
        $this->assertStringContainsString(self::DISPATCH_PIECE, $this->instructionsOnProfile(true));
    }

    public function test_an_agent_whose_profile_does_not_allow_subagents_reads_nothing_of_it(): void
    {
        $this->assertStringNotContainsString(self::DISPATCH_PIECE, $this->instructionsOnProfile(false));
    }

    /**
     * The instructions an agent on a profile with journal subagents on or off reads.
     */
    private function instructionsOnProfile(bool $canDispatch): string
    {
        $this->actor();

        $host = $this->host();

        $profile = $this->profile([
            'driver' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['canDispatchSubagents' => $canDispatch],
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $host->actorId));

        return $this->app->make(InstructionComposer::class)->textFor($host);
    }
}
