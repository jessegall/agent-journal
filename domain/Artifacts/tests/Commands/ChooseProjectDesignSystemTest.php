<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseProjectDesignSystem\ChooseProjectDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\ProjectsDomain;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseProjectDesignSystemCommand::class)]
#[RequiresOptionalDomain(ProjectsDomain::class)]
final class ChooseProjectDesignSystemTest extends EngineTestCase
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

    public function test_the_owner_of_a_project_chooses_on_its_page(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $save = ReaderActionAddress::of(ChooseProjectDesignSystemCommand::class, $project->id);

        $this->post($save, ['system' => $id])->assertRedirect();

        $this->assertSame($id, $this->choiceOf(ArtifactSystemChoice::scopeOfProject($project->id))?->artifact_id);

        $this->get(route('projects.show', $project->id))->assertInertia(
            fn (AssertableInertia $page) => $page->where('sections.choices.0.value', $id)
                ->where('sections.choices.0.save', $save),
        );
    }

    public function test_a_second_user_chooses_and_approves_for_it_too(): void
    {
        $this->actor();
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $other = $this->actor();
        $id = $this->systemOf($other);

        $this->post(ReaderActionAddress::of(ChooseProjectDesignSystemCommand::class, $project->id), ['system' => $id])
            ->assertRedirect();

        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(1)));

        $choice = $this->choiceOf(ArtifactSystemChoice::scopeOfProject($project->id));

        $this->assertSame($id, $choice?->artifact_id);
        $this->assertTrue($choice->hasApprovedRules());
    }

    public function test_an_agent_of_the_owner_neither_chooses_nor_approves_for_it(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person);
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Webshop')));
        $choose = new ChooseProjectDesignSystemCommand($project->id, ChooseSystemData::new($id));

        $this->dispatch($choose);

        $agent = $this->agentActor();

        foreach ([$choose, new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(1))] as $command) {
            try {
                $this->asActor($agent, fn (): mixed => $this->dispatch($command));
                $this->fail('An agent decided about the design system of a project.');
            } catch (ArtifactRefused) {
                $choice = $this->choiceOf(ArtifactSystemChoice::scopeOfProject($project->id));

                $this->assertSame($person->actorId(), $choice?->chosen_by);
                $this->assertFalse($choice->hasApprovedRules());
            }
        }
    }
}
