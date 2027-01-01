<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ShareRecordDialog;
use App\Http\Screens\PageRouteReader;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Layouts\ArtifactPageLayout;
use Domain\Artifacts\Http\Middleware\KeepScreenPageApart;
use Domain\Artifacts\Http\Pages\ArtifactShowPage;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Tests\Support\ReadsListenedEvents;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use Override;
use ReflectionClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactShowPage::class)]
final class ArtifactShowPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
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

    public function test_it_shows_the_title_who_made_the_version_and_one_frame(): void
    {
        [$agent, $id, $screen] = $this->publishedScreen();

        $this->get(route('artifacts.show', $id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('artifacts/Show')
            ->where('heading', 'Payment screens')
            ->where('head.newest', 1)
            ->where('head.share.label', __('core.receivers.share.pill'))
            ->where('line.madeBy', __('artifacts.page.made_by', ['name' => $agent->name(), 'version' => 1]))
            ->where('line.bringBack', null)
            ->where('sheet.total', 1)
            ->where('sheet.screen.line', null)
            ->where('sheet.screen.frame.width', $screen->width)
            ->where('sheet.screen.frame.height', $screen->height));
    }

    public function test_a_screen_that_is_worked_on_says_who_on_the_screen_and_in_the_rows(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home', 'cart'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1>',
            ],
            [
                'path' => 'screens/cart.html',
                'text' => '<h1>Cart</h1>',
            ],
        ], inProgress: ['cart']);

        $line = __('artifacts.screen.in_progress', ['name' => $agent->name()]);

        $this->get(route('artifacts.show', $id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sheet.screen.inProgress', null));

        $this->get(route('artifacts.version', [$id, 1, 'screen' => 2]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sheet.screen.inProgress', $line));

        $this->get(route('artifacts.version', [$id, 1, 'view' => 'screens']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('sheet.rows.0.screens.0.inProgress', null)
                ->where('sheet.rows.0.screens.1.inProgress', $line));
    }

    public function test_a_new_artifact_that_is_worked_on_says_who(): void
    {
        $agent = $this->agentActor();

        $this->asActor($agent, fn () => $this->dispatch(new CreateArtifactCommand(
            CreateArtifactData::new(type: ArtifactType::Design, title: 'Shop'),
            inProgress: ['*'],
        )));

        $id = Artifact::query()->sole()->id;

        $this->get(route('artifacts.show', $id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sheet.inProgress', __('artifacts.screen.in_progress_new.design', ['name' => $agent->name()])));
    }

    public function test_share_opens_with_the_title_of_the_artifact(): void
    {
        [, $id] = $this->publishedScreen();

        $record = RecordReference::to(Artifact::class, $id)->toText();

        $this->assertDialog(
            route('artifacts.show', $id),
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
            static fn (AssertableInertia $page) => $page->where('dialog.line', 'Payment screens'),
        );
    }

    public function test_a_report_gets_a_frame_without_a_height_of_its_own(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, 'Findings', ArtifactType::Report)->id;

        $named = [
            'name' => 'report',
            'title' => 'Report',
            'size' => 'report',
        ];

        $this->publish($agent, $id, 0, [
            [
                'path' => 'artifact.json',
                'text' => json_encode(['rows' => [['screens' => [$named]]]], JSON_THROW_ON_ERROR),
            ],
            [
                'path' => 'screens/report.html',
                'text' => '<h1>Findings</h1>',
            ],
        ]);

        $this->get(route('artifacts.show', $id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('sheet.screen.frame.width', 960)
            ->where('sheet.screen.frame.height', null));
    }

    public function test_thirty_screens_send_one_frame_and_read_the_screens_once(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;
        $names = array_map(static fn (int $number): string => "screen{$number}", range(1, 30));

        $screens = array_map(static fn (string $name): array => [
            'path' => "screens/{$name}.html",
            'text' => "<h1>{$name}</h1>",
        ], $names);

        $this->publish($agent, $id, 0, [$this->index(...$names), ...$screens]);

        $queries = $this->queriesOn('artifact_screens', fn () => $this->get(
            route('artifacts.show', [
                $id,
                'screen' => 3,
            ]),
        )->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('sheet.total', 30)
            ->where('sheet.position', 3)
            ->where('sheet.screen.title', 'Screen3')
            ->where('sheet.rows', [])));

        $this->assertCount(1, $queries);
    }

    public function test_html_in_a_title_stays_text(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, '<img src=x onerror=alert(1)>')->id;

        $this->get(route('artifacts.show', $id))
            ->assertDontSee('<img src=x', false)
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->where('heading', '<img src=x onerror=alert(1)>')
                ->where('sheet.screen', null));
    }

    public function test_it_frames_the_address_of_screens_alone(): void
    {
        [, $id] = $this->publishedScreen();

        $own = $this->policyOf($this->get(route('artifacts.show', $id)));
        $other = $this->policyOf($this->get(route('inboxes.index')));

        $frames = 'frame-src '.url('/artifact-screens').'/';

        $this->assertContains($frames, $own);
        $this->assertContains("frame-src 'self' blob:", $other);

        $this->assertSame(
            array_values(array_diff($other, ["frame-src 'self' blob:"])),
            array_values(array_diff($own, [$frames])),
        );
    }

    #[WritesRecords('a screen as a writer before an update leaves it')]
    public function test_a_frame_carries_the_waiting_word_only_while_its_screen_is_drawn_again(): void
    {
        [, $id, $screen] = $this->publishedScreen();

        $page = $this->get(route('artifacts.show', $id));

        $this->assertNull($page->inertiaProps('sheet.screen.frame.waitingLine'));

        ArtifactScreen::query()->whereKey($screen->id)->update(['rules' => 'another number']);

        $stale = $this->get(route('artifacts.show', $id));

        $this->assertSame(__('artifacts.screen.getting_ready'), $stale->inertiaProps('sheet.screen.frame.waitingLine'));
    }

    public function test_every_page_that_can_show_a_frame_is_kept_apart(): void
    {
        $registers = new ReflectionClass(ArtifactsDomain::class)->getAttributes(Registers::class)[0]->newInstance();

        $pages = array_filter($registers->pages, is_subclass_of(
            ?,
            ArtifactPageLayout::class,
        ));

        $this->assertCount(9, $pages);

        foreach ($pages as $page) {
            $route = $this->app->make(PageRouteReader::class)->routeOf($page);

            $this->assertContains(KeepScreenPageApart::class, $route->middleware, $page);
        }
    }

    public function test_it_is_loaded_whole_on_the_way_in_and_out(): void
    {
        [, $id] = $this->publishedScreen();
        $address = route('artifacts.show', $id);

        $own = $this->get($address)->viewData('page')['version'];
        $other = $this->get(route('inboxes.index'))->viewData('page')['version'];

        $this->assertNotSame($other, $own);

        $this->visitFrom($address, $other)->assertStatus(409)->assertHeader(Header::LOCATION, $address);
        $this->visitFrom(route('inboxes.index'), $own)->assertStatus(409);
        $this->visitFrom($address, $own)->assertOk();
    }

    public function test_another_user_reads_it_too(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->get(route('artifacts.show', $id))->assertOk();
    }

    /**
     * The visit of a browser whose page has the version.
     */
    private function visitFrom(string $address, string $version): TestResponse
    {
        $this->app->forgetScopedInstances();

        return $this->get($address, [
            Header::INERTIA => 'true',
            Header::VERSION => $version,
        ]);
    }

    /**
     * @param  TestResponse  $response
     * @return list<string>
     */
    private function policyOf(TestResponse $response): array
    {
        return explode('; ', (string) $response->headers->get('Content-Security-Policy'));
    }

    public function test_its_screens_listen_for_new_screens_and_versions_and_a_design_system_for_choices(): void
    {
        [, $id] = $this->publishedScreen();

        $system = $this->artifactOf($this->actor(), 'Tokens', ArtifactType::System)->id;
        $screens = ['ArtifactScreenEvent', 'ArtifactVersionEvent'];

        $this->assertSame($screens, $this->groupsListenedFor(route('artifacts.show', $id), 'sheet'));
        $this->assertSame([], $this->groupsListenedFor(route('artifacts.show', $id), 'system'));

        $this->assertSame(
            [...$screens, 'ArtifactChoiceEvent'],
            $this->groupsListenedFor(route('artifacts.show', $system), 'system'),
        );
    }
}
