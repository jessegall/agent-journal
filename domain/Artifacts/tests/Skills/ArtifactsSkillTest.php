<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Skills;

use App\Drivers\Claude\PrintDriver;
use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\SafeWithOutsiders;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Mcp\Tools\IndexArtifactsTool;
use Domain\Artifacts\Mcp\Tools\IndexDesignSystemsTool;
use Domain\Artifacts\Mcp\Tools\PublishArtifactTool;
use Domain\Artifacts\Mcp\Tools\ReadArtifactTool;
use Domain\Artifacts\Mcp\Tools\SearchDesignSystemsTool;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/resources/skills/artifacts/SKILL.md')]
final class ArtifactsSkillTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * @param  class-string<Driver>  $driver
     * @param  string  $model
     */
    #[TestWith([AppServerDriver::class, 'gpt-6-luna'], 'Codex')]
    #[TestWith([TerminalDriver::class, 'haiku'], 'Claude in a terminal')]
    #[TestWith([PrintDriver::class, 'haiku'], 'Claude without a window')]
    #[TestWith([StreamJsonDriver::class, 'haiku'], 'Claude in a container')]
    public function test_every_agent_is_told_of_artifacts(string $driver, string $model): void
    {
        $this->actor();

        $data = CreateAgentData::new(driver: $driver, model: $model, effort: 'low');
        $accountId = $driver === AppServerDriver::class ? $this->codexAccount('Codex') : $this->accountId();
        $agent = $this->dispatch(new CreateAgentCommand($accountId, $data));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);

        $given = array_column($this->app->make(InstructionComposer::class)->readingOrderFor($actor), 'key');

        $this->assertContains('artifacts', $given);
    }

    public function test_the_tools_that_change_something_require_the_skill(): void
    {
        $this->assertSame('artifacts', RequiresSkill::keyOf(CreateArtifactTool::class)->get());
        $this->assertSame('artifacts', RequiresSkill::keyOf(PublishArtifactTool::class)->get());
        $this->assertFileExists(base_path('domain/Artifacts/resources/skills/artifacts/SKILL.md'));
        $this->assertDirectoryDoesNotExist(base_path('domain/Documents/resources/skills/artifacts'));
    }

    public function test_a_chat_with_somebody_from_outside_gets_none_of_the_tools(): void
    {
        $tools = [
            CreateArtifactTool::class,
            PublishArtifactTool::class,
            ReadArtifactTool::class,
            IndexArtifactsTool::class,
            IndexDesignSystemsTool::class,
            SearchDesignSystemsTool::class,
        ];

        foreach ($tools as $tool) {
            $this->assertTrue(SafeWithOutsiders::findOn($tool)->isEmpty(), $tool);
        }
    }
}
