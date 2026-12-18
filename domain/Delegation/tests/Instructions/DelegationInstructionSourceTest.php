<?php

declare(strict_types=1);

namespace Domain\Delegation\Tests\Instructions;

use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Delegation\Instructions\DelegationInstructionSource;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Projects\Tests\Support\SeedsNativeHosts;

#[Tests(DelegationInstructionSource::class)]
final class DelegationInstructionSourceTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_an_agent_whose_profile_allows_subagents_reads_how_to_dispatch(): void
    {
        $this->assertStringContainsString('agents_dispatch', $this->instructionsOnProfile(true));
    }

    public function test_an_agent_whose_profile_does_not_allow_subagents_reads_nothing_of_it(): void
    {
        $this->assertSame('', $this->instructionsOnProfile(false));
    }

    /**
     * The dispatch instructions an agent on a profile with journal subagents on or off reads.
     */
    private function instructionsOnProfile(bool $canDispatch): string
    {
        $this->actor();

        $host = $this->host();

        $profile = $this->profile([
            'program' => 'codex',
            'model' => 'gpt-6-luna',
            'effort' => 'low',
            'access' => [
                'canDispatchSubagents' => $canDispatch,
            ],
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $host->actorId));

        $actor = $this->domain(ActorsApi::class)->findOrFail($host->actorId);
        $pieces = $this->app->make(DelegationInstructionSource::class)->instructionsFor($actor);

        return implode("\n", array_map(static fn (Instruction $piece): string => $piece->text, $pieces));
    }
}
