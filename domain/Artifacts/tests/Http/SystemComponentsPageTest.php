<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\SystemComponentsPage;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemComponentsPage::class)]
final class SystemComponentsPageTest extends EngineTestCase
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

    public function test_each_group_shows_its_largest_drawings_and_leaves_out_what_is_no_component(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person, $this->groupedFiles());

        $this->get(route('artifacts.components', $id))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/SystemComponents')
                ->where('listing.total', 6)
                ->where('listing.sections.0.name', 'Buttons')
                ->where('listing.sections.0.count', 4)
                ->has('listing.sections.0.cards', 3)
                ->where('listing.sections.0.cards.0.name', 'WideButton')
                ->where('listing.sections.1.name', 'Fields')
                ->where('listing.sections.2.name', __('artifacts.system.other'))
                ->where('listing.sections.2.cards.0.line', __('artifacts.system.no_preview'))
                ->where('listing.sections.2.cards.0.frame', null),
        );
    }

    public function test_the_query_names_a_group_and_the_words_to_find(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person, $this->groupedFiles());

        $this->get(route('artifacts.components', [
            $id,
            'group' => 'Buttons',
        ]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('listing.group', 'Buttons')
                ->has('listing.sections', 1)
                ->has('listing.sections.0.cards', 4),
        );

        $this->get(route('artifacts.components', [
            $id,
            'search' => 'button',
        ]))->assertInertia(
            fn (AssertableInertia $page) => $page->where('listing.sections.0.name', __('artifacts.system.found'))
                ->where('listing.sections.0.cards.0.name', 'Button')
                ->has('listing.sections.0.cards', 4),
        );

        $this->get(route('artifacts.components', [
            $id,
            'search' => 'setting',
        ]))->assertInertia(
            fn (AssertableInertia $page) => $page->has('listing.sections.0.cards', 1)
                ->where('listing.sections.0.cards.0.name', 'Switch'),
        );
    }
}
