<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\UseSystemVersionData;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Domain\Artifacts\Tests\Support\SeedsDesignSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemReader::class)]
final class DesignSystemPageTest extends EngineTestCase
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

    public function test_the_page_says_where_it_is_chosen_and_offers_the_yes_and_the_newer_version(): void
    {
        $owner = $this->actingOwner();
        $id = $this->systemOf($owner);

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($id)));

        $this->get(route('artifacts.show', $id))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/Show')
                ->where('system.chosenLine', __('artifacts.system.of_journal'))
                ->where('system.approve.version', 1)
                ->where('system.approve.note', trans_choice('artifacts.system.lines', 3, ['count' => 3]))
                ->where('system.newer', null)
                ->where('system.colours.0.color', '#2f6cc9')
                ->where('system.parts.1.name', 'Button')
                ->where('system.gets.0.isGiven', false)
                ->where('system.gets.1.value', __('artifacts.system.not_yet')),
        );

        $this->dispatch(new ApproveDesignSystemRulesCommand($id, ApproveRulesData::new(1)));
        $this->publishNewRules($owner, $id, 1);

        $this->get(route('artifacts.show', $id))->assertInertia(
            fn (AssertableInertia $page) => $page->where('system.newer.version', 2)
                ->where('system.approve', null)
                ->where('system.rules.0.change', 'removed'),
        );

        $this->dispatch(new UseDesignSystemVersionCommand($id, UseSystemVersionData::new(2)));

        $this->get(route('artifacts.show', $id))->assertInertia(
            fn (AssertableInertia $page) => $page->where('system.newer', null)->where('system.approve.version', 2),
        );
    }

    public function test_one_screen_of_it_opens_as_any_screen_does(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person);

        $this->get(route('artifacts.version', [$id, 1, 'screen' => 2]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('system', null)->where('sheet.screen.title', 'Button'),
        );
    }
}
