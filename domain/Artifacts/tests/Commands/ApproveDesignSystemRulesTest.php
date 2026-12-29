<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ApproveDesignSystemRulesCommand::class)]
final class ApproveDesignSystemRulesTest extends EngineTestCase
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

    public function test_the_yes_holds_for_the_version_that_was_read_and_is_kept_with_who_gave_it(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));
        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(1)));

        $choice = $this->choiceOf(ArtifactSystemChoice::JOURNAL);

        $this->assertTrue($choice?->hasApprovedRules());
        $this->assertSame($owner->actorId(), $choice->rules_by->get());
    }

    public function test_a_yes_for_a_version_that_is_not_in_use_is_refused(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));

        $this->expectException(ArtifactRefused::class);

        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(2)));
    }
}
