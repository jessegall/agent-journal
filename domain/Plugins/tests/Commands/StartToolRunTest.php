<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\StartToolRun\StartToolRunCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginCheckRunResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartToolRunCommand::class)]
final class StartToolRunTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPROJECTAAAAAAAAAAAAAAAA';

    private const string SECOND_PROJECT = '01JPROJECTBBBBBBBBBBBBBBBB';

    private Actor $agent;

    private ProjectPluginResource $choice;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $release = $this->approvedImport($owner, '2.0.0', ['project.read', 'checks.run', 'tools.run'], [
            'manifestVersion' => 2,
            'tools' => [
                [
                    'id' => 'check',
                    'title' => 'Check',
                    'description' => 'Checks the project.',
                    'input' => ['type' => 'object'],
                    'runs' => 'process',
                    'command' => ['commandments', 'check', '{project}'],
                ],
            ],
        ]);

        $this->choice = $this->switchedOn($owner, $release, self::PROJECT);
        $this->agent = $this->agentActor();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_an_agent_starts_a_run_on_the_project_it_works_in(): void
    {
        $this->workInProject(self::PROJECT);

        $run = $this->startRun();

        $this->assertSame($this->agent->actorId(), PluginCheckRun::query()->findOrFail($run->id)->actor_id);
    }

    public function test_an_agent_of_another_project_is_refused(): void
    {
        $this->workInProject(self::SECOND_PROJECT);

        $this->expectException(PluginRefused::class);

        $this->startRun();
    }

    /**
     * The run the agent starts by the tool.
     */
    private function startRun(): PluginCheckRunResource
    {
        $command = new StartToolRunCommand($this->choice->pluginId, $this->choice->id);

        return $this->asActor($this->agent, fn (): PluginCheckRunResource => $this->dispatch($command));
    }
}
