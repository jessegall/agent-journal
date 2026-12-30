<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\SystemStylesPage;
use Domain\Artifacts\Tests\Support\SeedsShownSystems;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SystemStylesPage::class)]
final class SystemStylesPageTest extends EngineTestCase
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

    public function test_the_colours_stand_in_groups_by_the_start_of_their_names(): void
    {
        $person = $this->actor();

        $tokens = json_encode([
            'color' => [
                'themes' => [['id' => 'light'], ['id' => 'dark']],
                'tokens' => [
                    [
                        'name' => 'text',
                        'value' => '#111111',
                    ],
                    [
                        'name' => 'text-2',
                        'value' => '#222222',
                    ],
                    [
                        'name' => 'brand',
                        'value' => [
                            'light' => '#2f6cc9',
                            'dark' => '#82b1f5',
                        ],
                    ],
                ],
            ],
            'radius' => ['tokens' => [[
                'name' => 'small',
                'value' => '4px',
            ]]],
        ], JSON_THROW_ON_ERROR);

        $id = $this->systemOf($person, ['tokens.json' => $tokens]);

        $this->get(route('artifacts.styles', $id))->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('artifacts/SystemStyles')
                ->where('styles.groups.0.name', 'Text')
                ->where('styles.groups.0.colours.0.look', 'word')
                ->where('styles.groups.1.name', __('artifacts.system.other'))
                ->where('styles.groups.1.colours.0.values', ['#2f6cc9', '#82b1f5'])
                ->where('styles.shape.corners.0.value', '4px')
                ->has('styles.themes', 2),
        );
    }

    public function test_an_artifact_that_is_no_design_system_has_no_such_page(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, 'Screens')->id;

        $this->withExceptionHandling();

        $this->get(route('artifacts.styles', $id))->assertNotFound();
    }
}
