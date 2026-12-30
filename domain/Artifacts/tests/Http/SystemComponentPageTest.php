<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\SystemComponentPage;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemComponentPage::class)]
final class SystemComponentPageTest extends EngineTestCase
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

    public function test_a_component_has_its_drawing_in_each_theme_its_siblings_and_its_readme(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person, $this->groupedFiles());

        $this->get(route('artifacts.component', [$id, 'Button']))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/SystemComponent')
                ->where('line.here', 'Spoke')
                ->where('detail.summary', 'Button books a repair.')
                ->has('detail.siblings', 4)
                ->has('detail.frames', 2)
                ->where('detail.sections.0.title', 'When to use it')
                ->where(
                    'detail.sections.0.html',
                    static fn (string $html): bool => str_contains($html, route('artifacts.component', [$id, 'Switch'], absolute: false)),
                ),
        );
    }

    public function test_a_name_the_system_does_not_have_is_not_found(): void
    {
        $person = $this->actor();
        $id = $this->systemOf($person, $this->groupedFiles());

        $this->withExceptionHandling();

        $this->get(route('artifacts.component', [$id, 'Cover']))->assertRedirect();
    }
}
