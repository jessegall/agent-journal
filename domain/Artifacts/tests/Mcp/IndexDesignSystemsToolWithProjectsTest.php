<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Mcp\Tools\IndexDesignSystemsTool;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexDesignSystemsTool::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class IndexDesignSystemsToolWithProjectsTest extends EngineTestCase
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

    public function test_a_system_of_a_project_is_listed_with_that_project(): void
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $ofJournal = $this->systemOf($owner);
        $ofProject = $this->systemOf($owner);
        $projectId = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')))->id;

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($ofJournal)));
        $this->dispatch(new ChooseProjectDesignSystemCommand($projectId, ChooseSystemData::new($ofProject)));

        $this->asActor($agent, static fn () => JournalServer::tool(IndexDesignSystemsTool::class))
            ->assertSee(['"total":2', '"defaultIn":["Webshop"]', '"defaultIn":["Journal"]']);
    }
}
