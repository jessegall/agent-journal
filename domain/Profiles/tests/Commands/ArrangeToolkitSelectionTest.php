<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\ArrangeToolkitSelection\ArrangeToolkitSelectionCommand;
use Domain\Profiles\Data\ArrangeToolkitSelectionData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SavesToolkitChoices;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Override;

#[CommandTest(ArrangeToolkitSelectionCommand::class)]
final class ArrangeToolkitSelectionTest extends EngineTestCase
{
    use SavesToolkitChoices;
    use SeedsProfiles;
    use UsesTestCatalogs;

    private ProfileResource $profile;

    /**
     * @return void
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->useDockerStandIn();
        $this->importCatalogue('two-steps');
        $this->observeTarget('claude');

        $this->profile = $this->profile();
    }

    public function test_the_order_is_kept_without_a_new_version_or_a_build(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1', 'both-kit@1']);
        $this->assertSame(['demo-kit', 'both-kit'], $this->stackKeys());

        $this->arrange(['both-kit', 'demo-kit']);

        $this->assertSame(['both-kit', 'demo-kit'], $this->stackKeys());
        $this->assertSame(1, $this->selectionOf($this->profile)->version);
        $this->assertCount(1, $this->buildsOf($this->profile));
    }

    public function test_a_toolkit_without_a_position_stands_on_top(): void
    {
        $this->saveKits($this->profile, 0, ['demo-kit@1', 'both-kit@1']);
        $this->arrange(['both-kit']);

        $this->assertSame(['demo-kit', 'both-kit'], $this->stackKeys());
    }

    public function test_a_profile_that_never_had_a_toolkit_is_refused(): void
    {
        $this->expectException(ProfileRefused::class);

        $this->arrange([]);
    }

    /**
     * Gives the profile's toolkits the order.
     *
     * @param  list<string>  $keys
     */
    private function arrange(array $keys): void
    {
        $data = ArrangeToolkitSelectionData::from(['arrangement' => $keys]);

        $this->dispatch(new ArrangeToolkitSelectionCommand($this->profile->id, $data));
    }

    /**
     * The keys of the profile's toolkits from the top down.
     *
     * @return list<string>
     */
    private function stackKeys(): array
    {
        $stack = $this->selectionOf($this->profile)->stack();

        return array_map(static fn (FrozenEntryData $toolkit): string => $toolkit->reference->key, $stack);
    }
}
