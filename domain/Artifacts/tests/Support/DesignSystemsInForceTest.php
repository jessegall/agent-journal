<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(DesignSystemsInForce::class)]
final class DesignSystemsInForceTest extends EngineTestCase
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

    #[WritesRecords('more choices than one read gives, by people who are gone')]
    public function test_a_choice_that_holds_is_found_behind_any_number_that_do_not(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));

        $held = ArtifactSystemChoice::query()->inScope(ArtifactSystemChoice::JOURNAL)->firstOrFail();
        $rows = [];

        foreach (range(1, 500) as $number) {
            $rows[] = [
                ...$held->getAttributes(),
                'id' => sprintf('%026d', $number),
                'scope' => ArtifactSystemChoice::scopeOfProject((string) $number),
                'chosen_by' => sprintf('%026d', 0),
                'version' => 2,
            ];
        }

        ArtifactSystemChoice::query()->insert($rows);

        $this->assertSame($id, $this->app->make(DesignSystemsInForce::class)->requireNamed($id)->system->id);
    }
}
