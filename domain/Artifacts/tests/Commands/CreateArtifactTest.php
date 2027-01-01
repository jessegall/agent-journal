<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Events\ArtifactCreated;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateArtifactCommand::class)]
final class CreateArtifactTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsArtifacts;

    public function test_an_artifact_belongs_to_its_agent_and_to_the_user_of_that_agent(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();

        $this->recordEvents();

        $artifact = $this->artifactOf($agent);
        $stored = Artifact::query()->findOrFail($artifact->id);

        $this->assertSame($agent->actorId(), $stored->actor_id);
        $this->assertSame($user->actorId(), $stored->user_id);
        $this->assertSame(0, $stored->version);
        $this->assertTrue($stored->summary->isEmpty());
        $this->assertRaised(ArtifactCreated::class);
    }

    public function test_a_title_and_a_summary_take_no_line_end(): void
    {
        foreach ([["Plan\nSecond line", 'One line.'], ['Plan', "One line.\u{2028}Another."]] as [$title, $summary]) {
            $this->assertThrows(
                fn () => CreateArtifactData::new(ArtifactType::Design, $title, $summary),
                ValidationException::class,
            );
        }
    }
}
