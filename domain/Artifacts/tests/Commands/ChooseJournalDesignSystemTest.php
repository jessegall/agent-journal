<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChooseJournalDesignSystemCommand::class)]
final class ChooseJournalDesignSystemTest extends EngineTestCase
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

    public function test_an_owner_chooses_a_system_for_one_version_without_a_yes_to_its_rules_and_ends_it_again(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->choose($id);

        $choice = $this->choiceOf(ArtifactSystemChoice::JOURNAL);

        $this->assertSame([$id, 1, $owner->actorId()], [$choice?->artifact_id, $choice?->version, $choice?->chosen_by]);
        $this->assertFalse($choice->hasApprovedRules());

        $this->choose(null);

        $this->assertNull($this->choiceOf(ArtifactSystemChoice::JOURNAL));
    }

    public function test_what_is_no_design_system_is_not_chosen(): void
    {
        $owner = $this->actingOwner();
        $design = $this->artifactOf($owner);

        $this->expectException(ArtifactRefused::class);

        $this->choose($design->id);
    }

    public function test_a_user_who_does_not_own_the_journal_cannot_choose(): void
    {
        $this->actingOwner();
        $user = $this->actor();
        $id = $this->systemOf($user);

        $this->withExceptionHandling();

        $this->post(ReaderActionAddress::withoutRecord(ChooseJournalDesignSystemCommand::class), ['system' => $id])
            ->assertNotFound();

        $this->assertNull($this->choiceOf(ArtifactSystemChoice::JOURNAL));
    }

    private function choose(string|null $systemId): void
    {
        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($systemId)));
    }
}
