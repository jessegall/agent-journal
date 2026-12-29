<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Http\Pages\ArtifactSharePage;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactSharePage::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class ArtifactSharePageTest extends EngineTestCase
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

    public function test_any_person_sees_where_sharing_stands_and_no_digest(): void
    {
        $this->sharedLink($this->artifactId);

        $second = $this->newActor();

        $this->signIn($second);

        $response = $this->get(route('artifacts.share', [$this->artifactId, 1]))->assertInertia(
            static fn (AssertableInertia $page) => $page
                ->component('artifacts/Share')
                ->where('review.address', self::ORIGIN)
                ->where('review.generation', 1)
                ->has('review.linkEndsAt'),
        );

        $response->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString(hash('sha256', 'first secret'), $response->getContent());
    }

    public function test_it_finds_nothing_for_a_version_that_is_not_there(): void
    {
        $this->withExceptionHandling();

        $this->get(route('artifacts.share', [$this->artifactId, 9]))->assertNotFound();
    }
}
