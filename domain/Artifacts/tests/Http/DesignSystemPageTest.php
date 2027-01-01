<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Data\ApproveRulesData;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Http\Resolvers\SystemReader;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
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
    use SeedsShownSystems;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_the_overview_shows_the_look_and_the_tabs_of_what_it_has(): void
    {
        $owner = $this->actingOwner();
        $artifactId = $this->systemOf($owner, $this->groupedFiles());

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($artifactId)));

        $this->get(route('artifacts.show', $artifactId))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/Show')
                ->where('line.here', 'Spoke')
                ->has('line.steps', 1)
                ->where('systemHead.tabs.0.key', 'overview')
                ->where('systemHead.tabs.0.isOpen', true)
                ->where('systemHead.tabs.1.key', 'styles')
                ->where('systemHead.tabs.2.key', 'components')
                ->where('systemHead.tabs.3.key', 'rules')
                ->where('systemHead.tabs.3.asks', true)
                ->where('system.name', 'Spoke')
                ->has('system.looks', 2)
                ->has('system.looks.0.drawings', 2)
                ->where(
                    'system.uses.0.value',
                    __('artifacts.page.version', ['version' => 1]).' · '.__('artifacts.system.needs_approval'),
                ),
        );

        $this->dispatch(new ApproveDesignSystemRulesCommand($artifactId, ApproveRulesData::new(1)));

        $this->get(route('artifacts.show', $artifactId))->assertInertia(
            fn (AssertableInertia $page) => $page->where('systemHead.tabs.3.asks', false)
                ->where('system.uses.0.value', __('artifacts.page.version', ['version' => 1])),
        );
    }

    public function test_a_system_with_only_colours_and_rules_has_no_components_tab_and_shows_its_colours(): void
    {
        $person = $this->actingOwner();
        $id = $this->systemOf($person, $this->onlyFiles());

        $this->get(route('artifacts.show', $id))->assertInertia(
            fn (AssertableInertia $page) => $page->has('systemHead.tabs', 3)
                ->where('systemHead.tabs.2.key', 'rules')
                ->has('system.tiles', 3)
                ->where('system.tiles.1.name', 'night')
                ->where('system.tagline', 'Plain and read from a distance.')
                ->where('system.type', null)
                ->where('system.shape', null)
                ->where('system.uses.0.label', __('artifacts.system.not_chosen')),
        );
    }

    public function test_one_screen_of_it_opens_as_any_screen_does(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person);

        $this->get(route('artifacts.version', [
            $id,
            1,
            'screen' => 2,
        ]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('system', null)
                ->where('systemHead', null)
                ->where('sheet.screen.title', 'Button'),
        );
    }

    public function test_an_old_system_version_shows_its_own_screens_and_restore_action(): void
    {
        $person = $this->actingOwner();
        $id = $this->systemOf($person);

        $this->publishNewRules($person, $id, 1);
        $this->publishNewRules($person, $id, 2);

        foreach ([1, 2, 1] as $version) {
            $this->get(route('artifacts.version', [$id, $version]))->assertInertia(
                fn (AssertableInertia $page) => $page->where('system', null)
                    ->where('systemHead', null)
                    ->where('line.version', $version)
                    ->where('head.newest', 3)
                    ->where('line.bringBack.confirm', __('artifacts.actions.restore_question', ['version' => $version]))
                    ->has('sheet.rows'),
            );
        }
    }
}
