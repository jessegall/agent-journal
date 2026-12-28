<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Instructions;

use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Instructions\Contracts\InstructionComposer;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Instructions\ArtifactSkillFilter;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactSkillFilter::class)]
final class ArtifactSkillFilterTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     * @param  list<string>  $refused
     */
    #[TestWith([StreamJsonDriver::class, 'haiku', []], 'Claude in a container')]
    #[TestWith([PrintDriver::class, 'haiku', []], 'Claude without a window')]
    #[TestWith([TerminalDriver::class, 'haiku', ['artifacts']], 'Claude in a terminal, which publishes itself')]
    #[TestWith([AppServerDriver::class, 'gpt-6-luna', ['artifacts']], 'Codex, which has no artifacts')]
    public function test_only_a_claude_that_cannot_publish_a_page_gets_the_skill_on_handing_it_over(
        string $driver,
        string $model,
        array $refused,
    ): void {
        $this->actor();

        $data = CreateAgentData::new(driver: $driver, model: $model, effort: 'low');
        $account = $driver === AppServerDriver::class ? $this->codexAccount('Codex') : $this->accountId();
        $agent = $this->dispatch(new CreateAgentCommand($account, $data));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);

        $this->assertSame($refused, $this->app->make(ArtifactSkillFilter::class)->refusedKeys($actor));

        // The lines that name the skill stand in the text every agent has of the journal, under the same key.
        $given = array_column($this->app->make(InstructionComposer::class)->readingOrderFor($actor), 'key');

        $this->assertSame($refused === [], in_array('artifacts', $given, true));
    }

    public function test_a_user_is_no_agent_and_gets_no_such_skill(): void
    {
        $this->assertSame(['artifacts'], $this->app->make(ArtifactSkillFilter::class)->refusedKeys($this->actor()));
    }
}
