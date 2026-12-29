<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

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

    public function test_another_user_finds_no_page(): void
    {
        [, $id] = $this->publishedScreen();

        $this->actor();

        $this->withExceptionHandling()->get(route('artifacts.versions', $id))->assertNotFound();
    }
}
