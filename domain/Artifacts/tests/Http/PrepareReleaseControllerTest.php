<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Http\Controllers\PrepareReleaseController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PrepareReleaseController::class)]
final class PrepareReleaseControllerTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    private User $person;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $this->person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_it_starts_a_copy_for_a_page_of_this_journal(): void
    {
        $this->lease();

        $this->post(route('artifacts.releases.create', $this->artifactId), ['version' => 1], $this->ownPage())
            ->assertRedirect()
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertDatabaseCount('artifact_releases', 1);
    }

    public function test_it_gives_up_the_review_the_person_saw_for_a_new_one(): void
    {
        $this->lease();

        $first = $this->preparedRelease($this->artifactId);

        $this->post(route('artifacts.releases.create', $this->artifactId), [
            'version' => 1,
            'replaces' => $first->id,
        ], $this->ownPage())->assertRedirect();

        $this->assertDatabaseMissing('artifact_releases', ['id' => $first->id]);
        $this->assertDatabaseCount('artifact_releases', 1);
    }

    public function test_it_finds_nothing_for_another_address_a_missing_artifact_or_a_guest(): void
    {
        $this->withExceptionHandling();

        $this->lease();

        $route = route('artifacts.releases.create', $this->artifactId);

        $this->post($route, ['version' => 1], ['Sec-Fetch-Site' => 'cross-site'])->assertNotFound();
        $this->post($route, ['version' => 1], ['Origin' => 'https://elsewhere.example'])->assertNotFound();
        $this->post($route, ['version' => 1])->assertNotFound();
        $this->post(route('artifacts.releases.create', '01missing'), ['version' => 1], $this->ownPage())->assertNotFound();

        $this->app['auth']->guard()->logout();
        $this->post($route, ['version' => 1], $this->ownPage())->assertRedirect(route('login'));
        $this->assertDatabaseCount('artifact_releases', 0);
    }

    /**
     * The headers a browser sends with a post of a page of this journal.
     *
     * @return array<string, string>
     */
    private function ownPage(): array
    {
        return ['Sec-Fetch-Site' => 'same-origin'];
    }
}
