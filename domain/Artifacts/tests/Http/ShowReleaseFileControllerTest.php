<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\ShowReleaseFileController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowReleaseFileController::class)]
final class ShowReleaseFileControllerTest extends EngineTestCase
{
    use SharesByLink;

    private string $artifactId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('artifact-releases');

        $person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($person);
        $this->lease();
    }

    public function test_the_reviewer_reads_the_exact_bytes_as_text(): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->get(route('artifacts.releases.file', [$this->artifactId, $release->id, 1]))
            ->assertOk()
            ->assertContent((string) Storage::disk('artifact-releases')->get("{$release->id}/1"))
            ->assertHeader('Content-Type', 'text/plain; charset=utf-8');
    }

    public function test_another_person_finds_nothing(): void
    {
        $this->withExceptionHandling();

        $release = $this->readyRelease($this->artifactId);

        $this->signIn($this->newActor());

        $this->get(route('artifacts.releases.file', [$this->artifactId, $release->id, 1]))->assertNotFound();
    }
}
