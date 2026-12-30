<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Pages\ArtifactSourcePage;
use Domain\Artifacts\Tests\Support\ReadsListenedEvents;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactSourcePage::class)]
final class ArtifactSourcePageTest extends EngineTestCase
{
    use ReadsListenedEvents;
    use SeedsAccounts;
    use ShowsScreens;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');

        $this->actor();
    }

    public function test_it_shows_one_file_as_text_and_what_was_left_out(): void
    {
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders</h1><script>alert(1)</script>',
            ],
        ]);

        $this->get(route('artifacts.source', [
            $id,
            1,
            'file' => 2,
        ]))
            ->assertDontSee('<script>alert(1)', false)
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->component('artifacts/Source')
                ->has('source.files', 2)
                ->where('source.files.1.path', 'screens/home.html')
                ->where('source.files.1.isShown', true)
                ->where('source.code', '<h1>Orders</h1><script>alert(1)</script>')
                ->where('source.language', 'html')
                ->has('source.leftOut', 1));
    }

    public function test_another_user_reads_it_too(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->get(route('artifacts.source', [$id, 1]))->assertOk();
    }

    public function test_the_source_listens_only_for_what_happens_to_screens(): void
    {
        [, $id] = $this->publishedScreen();

        $address = route('artifacts.source', [$id, 1]);

        $this->assertSame(['ArtifactScreenEvent'], $this->groupsListenedFor($address, 'source'));
    }
}
