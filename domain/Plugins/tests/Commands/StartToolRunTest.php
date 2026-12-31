<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plugins\Commands\StartToolRun\StartToolRunCommand;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Resources\PluginCheckRunResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Support\ScansWithImage;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartToolRunCommand::class)]
final class StartToolRunTest extends EngineTestCase
{
    use ScansWithImage;
    use SeedsAccounts;
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string SECOND_PROJECT = '01JPR0JECTBBBBBBBBBBBBBBBB';

    private Actor $agent;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $release = $this->approvedImport($owner, '2.0.0', ['project.read', 'checks.run', 'checks.run-image', 'tools.run'], [
            'checker' => self::SCANNER_CHECKER,
            'manifestVersion' => 2,
            'tools' => [
                [
                    'id' => 'check',
                    'title' => 'Check',
                    'description' => 'Checks the project.',
                    'input' => ['type' => 'object'],
                    'runs' => 'process',
                    'command' => ['lines', 'scan', '{project}'],
                ],
            ],
        ]);

        $this->choice = $this->switchedOn($owner, $release, self::PROJECT);
        $this->agent = $this->agentActor();
    }

    /**
     * {@inheritDoc}
     */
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

        $this->assertSame($this->agent->actorId(), $run->actorId);
        $this->assertSame($this->choice->pluginId, $run->pluginId);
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
