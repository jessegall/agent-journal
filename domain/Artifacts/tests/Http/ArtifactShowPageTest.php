<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Pages\ArtifactShowPage;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactShowPage::class)]
final class ArtifactShowPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShowsScreens;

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
            ->where('madeBy', "Made by {$agent->name()} · Version 1")
            ->where('frame.address', "/artifact-screens/{$screen->id}")
            ->where('frame.width', $screen->width)
            ->where('frame.height', $screen->height));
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
            ->where('frame.width', 960)
            ->where('frame.height', null));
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

    public function test_who_may_not_read_it_finds_no_page(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->withExceptionHandling()->get(route('artifacts.show', $id))->assertNotFound();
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
     * @return list<string>
     */
    private function policyOf(TestResponse $response): array
    {
        return explode('; ', (string) $response->headers->get('Content-Security-Policy'));
    }
}
