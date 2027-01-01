<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\ImportDesignSystem\ImportDesignSystemCommand;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImportDesignSystemCommand::class)]
final class ImportDesignSystemTest extends EngineTestCase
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

    public function test_an_agent_brings_no_system_in(): void
    {
        $this->actor();
        $agent = $this->agentActor();

        try {
            $this->asActor($agent, fn () => $this->dispatch(new ImportDesignSystemCommand('Spoke', [], [], false)));

            $this->fail('The system was made.');
        } catch (ArtifactRefused $refusal) {
            $this->assertSame('artifact.system_by_person_only', $refusal->refusal);
        }

        $this->assertSame(0, Artifact::query()->count());
    }

    public function test_a_default_that_may_not_be_chosen_leaves_no_system(): void
    {
        $this->actingOwner();
        $this->actor();

        try {
            $this->dispatch(new ImportDesignSystemCommand('Spoke', [], [], true));

            $this->fail('The system was made.');
        } catch (ArtifactRefused $refusal) {
            $this->assertSame('artifact.may_not_choose', $refusal->refusal);
        }

        $this->assertSame(0, Artifact::query()->count());
        $this->assertSame(0, ArtifactSystemChoice::query()->count());
    }

    public function test_a_large_system_import_reads_reservations_in_parts(): void
    {
        $person = $this->actingOwner();
        $files = [];

        for ($number = 0; $number < 495; $number++) {
            $files["part{$number}.md"] = "Part {$number}";
        }

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));
        $id = $this->systemOf($person, $files);

        $this->assertCount(501, Artifact::query()->findOrFail($id)->filesAt(1));
    }
}
