<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Mcp\Tools\CreateArtifactTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\ArtifactGuide;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateArtifactTool::class)]
final class CreateArtifactToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_an_artifact_is_made_for_the_agent_and_the_project_it_names(): void
    {
        $this->actor();
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => JournalServer::tool(CreateArtifactTool::class, [
            'type' => 'design',
            'title' => 'Checkout',
            'summary' => 'The way to pay.',
            'project' => 'project-one',
        ]))->assertHasNoErrors()->assertSee(['"version":0', '"earlierArtifacts":0', '"link":"artifact:']);

        $artifact = Artifact::query()->sole();

        $this->assertSame($agent->actorId(), $artifact->actor_id);
        $this->assertSame(ArtifactType::Design, $artifact->type);
        $this->assertSame('project-one', $artifact->project_key->get());
    }

    public function test_a_report_gets_another_guide_than_a_design_and_only_a_count_of_earlier_artifacts(): void
    {
        $user = $this->actor();
        $this->artifactOf($user, 'Harbour secrets');

        $report = JournalServer::tool(CreateArtifactTool::class, ['type' => 'report', 'title' => 'Sales']);

        $report->assertSee([$this->guide(ArtifactType::Report), '"earlierArtifacts":1'])
            ->assertDontSee([$this->guide(ArtifactType::Design), 'Harbour secrets']);

        JournalServer::tool(CreateArtifactTool::class, ['type' => 'design', 'title' => 'Shop'])
            ->assertSee($this->guide(ArtifactType::Design))
            ->assertDontSee($this->guide(ArtifactType::Report));
    }

    public function test_a_type_that_is_none_makes_nothing(): void
    {
        $this->actor();

        JournalServer::tool(CreateArtifactTool::class, ['type' => 'poster', 'title' => 'Sales'])->assertHasErrors();

        $this->assertSame(0, Artifact::query()->count());
    }

    /**
     * The guide of the type as it stands in an answer.
     */
    private function guide(ArtifactType $type): string
    {
        $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        $guide = $this->app->make(ArtifactGuide::class)->of($type);

        return trim(json_encode($guide, $flags), '"');
    }
}
