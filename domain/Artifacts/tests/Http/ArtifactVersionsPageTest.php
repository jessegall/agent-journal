<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Http\Pages\ArtifactVersionsPage;
use Domain\Artifacts\Tests\Support\ShowsScreens;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactVersionsPage::class)]
final class ArtifactVersionsPageTest extends EngineTestCase
{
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

    public function test_it_lists_the_versions_the_newest_first_each_with_its_address(): void
    {
        [$agent, $id] = $this->publishedScreen();

        $this->publish($agent, $id, 1, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders again</h1>',
            ],
        ]);

        $this->get(route('artifacts.versions', $id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('artifacts/Versions')
            ->has('versions', 2)
            ->where('versions.0.detail', 'Version 2')
            ->where('versions.0.href', route('artifacts.show', $id))
            ->where('versions.1.href', route('artifacts.version', [$id, 1])));
    }

    public function test_each_version_says_what_changed_in_it(): void
    {
        [$agent, $id] = $this->publishedScreen();

        $this->publishHome($agent, $id, 1, '<h1>Orders by date</h1>', 'Added the date.');
        $this->publishHome($agent, $id, 2, '<h1>Orders and total</h1>', 'Added the total.');

        $this->get(route('artifacts.versions', $id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->has('versions', 3)
            ->where('versions.0.change', 'Added the total.')
            ->where('versions.1.change', 'Added the date.')
            ->where('versions.2.change', 'Changed the screens.'));
    }

    public function test_another_user_reads_them_too(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->get(route('artifacts.versions', $id))->assertOk();
    }

    /**
     * Publishes a new home screen on the version, with what changed.
     */
    private function publishHome(Actor $agent, string $id, int $basedOn, string $text, string $change): void
    {
        $home = [
            'path' => 'screens/home.html',
            'text' => $text,
        ];

        $this->publish($agent, $id, $basedOn, [$home], change: $change);
    }
}
