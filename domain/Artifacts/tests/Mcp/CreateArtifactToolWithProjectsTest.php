<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateArtifactTool::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class CreateArtifactToolWithProjectsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsDesignSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_the_system_of_the_project_counts_before_that_of_the_journal(): void
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $ofJournal = $this->systemOf($owner);
        $ofProject = $this->systemOf($owner);
        $shop = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')))->id;
        $other = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Windows')))->id;

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($ofJournal)));
        $this->dispatch(new ChooseProjectDesignSystemCommand($shop, ChooseSystemData::new($ofProject)));

        foreach ([$shop => $ofProject, $other => $ofJournal] as $project => $expected) {
            $this->asActor($agent, static fn () => JournalServer::tool(CreateArtifactTool::class, [
                'type' => 'design',
                'title' => $project,
                'project' => $project,
            ]))->assertHasNoErrors();

            $this->assertSame($expected, Artifact::query()->where('title', $project)->sole()->system_artifact_id);
        }
    }
}
