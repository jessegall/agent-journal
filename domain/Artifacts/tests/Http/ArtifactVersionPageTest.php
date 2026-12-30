<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\ArtifactVersionPage;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Tests\Support\ReadsListenedEvents;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactVersionPage::class)]
final class ArtifactVersionPageTest extends EngineTestCase
{
    use ReadsListenedEvents;
    use SeedsAccounts;
    use ShowsScreens;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    public function test_an_earlier_version_says_so_and_can_be_brought_back(): void
    {
        [$agent, $id] = $this->twoVersions();

        $response = $this->get(route('artifacts.version', [$id, 1]));

        $response->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('artifacts/Show')
            ->where('line.version', 1)
            ->where('head.newest', 2)
            ->where('line.bringBack.label', __('artifacts.actions.bring_back'))
            ->where('line.bringBack.confirm', __('artifacts.actions.restore_question', ['version' => 1])));

        $this->post($response->viewData('page')['props']['line']['bringBack']['href'])->assertRedirect();

        $this->assertSame(3, Artifact::query()->findOrFail($id)->version);
    }

    public function test_the_rows_hold_every_screen_with_its_title_and_size(): void
    {
        [, $id] = $this->twoVersions();

        $this->get(route('artifacts.version', [
            $id,
            2,
            'view' => 'screens',
        ]))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->where('sheet.screen', null)
                ->has('sheet.rows', 1)
                ->where('sheet.rows.0.screens.0.title', 'Home')
                ->where('sheet.rows.0.screens.0.size', '1280 × 800'),
        );
    }

    public function test_a_version_that_is_not_there_is_no_page_and_another_user_reads_one(): void
    {
        [, $id] = $this->twoVersions();

        $this->withExceptionHandling()->get(route('artifacts.version', [$id, 9]))->assertNotFound();

        $this->actor();

        $this->get(route('artifacts.version', [$id, 1]))->assertOk();
    }

    public function test_a_page_that_stays_on_a_version_listens_for_no_newer_one(): void
    {
        [, $id] = $this->publishedScreen();

        $address = route('artifacts.version', [$id, 1]);

        $this->assertSame(['ArtifactScreenEvent'], $this->groupsListenedFor($address, 'sheet'));
    }

    /**
     * A design whose first screen changed once.
     *
     * @return array{object, string}
     */
    private function twoVersions(): array
    {
        [$agent, $id] = $this->publishedScreen();

        $this->publish($agent, $id, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders again</h1>',
            ],
        ]);

        return [$agent, $id];
    }
}
