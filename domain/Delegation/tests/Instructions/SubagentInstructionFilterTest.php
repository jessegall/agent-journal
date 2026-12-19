<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Instructions;

use App\Engine\Instructions\InstructionComposer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Delegation\Instructions\SubagentInstructionFilter;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[Tests(SubagentInstructionFilter::class)]
final class SubagentInstructionFilterTest extends EngineTestCase
{
    use SeedsNativeHosts;

    /**
     * The line over the piece that says how to dispatch.
     */
    private const string DISPATCH_PIECE = '=== dispatch ===';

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
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => ['canDispatchSubagents' => $canDispatch],
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $host->actorId));

        $actor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);

        return $this->app->make(InstructionComposer::class)->textFor($actor);
    }
}
