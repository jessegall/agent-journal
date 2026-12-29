<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\UseSystemVersionData;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UseDesignSystemVersionCommand::class)]
final class UseDesignSystemVersionTest extends EngineTestCase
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

    public function test_a_newer_version_waits_for_its_own_yeses_and_the_one_in_use_is_kept(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));
        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(1)));
        $this->dispatch(new UpdateSettingCommand(ArtifactVersion::KEPT_EACH, '1'));

        $this->publishNewRules($owner, $id, 1);
        $this->publishNewRules($owner, $id, 2);

        $this->assertSame(1, $this->choiceOf(ArtifactSystemChoice::JOURNAL)?->version);
        $this->assertSame([1, 3], Artifact::query()->findOrFail($id)->versions()->orderBy('number')
            ->pluck('number')->all());

        $this->dispatch(new UseDesignSystemVersionCommand($id, UseSystemVersionData::new(3)));

        $choice = $this->choiceOf(ArtifactSystemChoice::JOURNAL);

        $this->assertSame(3, $choice?->version);
        $this->assertFalse($choice->hasApprovedRules());
    }

    public function test_a_version_that_is_no_longer_the_newest_is_not_taken(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));
        $this->publishNewRules($owner, $id, 1);
        $this->publishNewRules($owner, $id, 2);

        try {
            $this->dispatch(new UseDesignSystemVersionCommand($id, UseSystemVersionData::new(2)));
            $this->fail('An older version was taken.');
        } catch (ArtifactRefused) {
            $this->assertSame(1, $this->choiceOf(ArtifactSystemChoice::JOURNAL)?->version);
        }
    }

    public function test_who_chose_it_nowhere_cannot_move_a_version_on(): void
    {
        $this->actingOwner();
        $user = $this->actor();
        $id = $this->systemOf($user);

        $this->expectException(ArtifactRefused::class);

        $this->dispatch(new UseDesignSystemVersionCommand($id, UseSystemVersionData::new(1)));
    }
}
