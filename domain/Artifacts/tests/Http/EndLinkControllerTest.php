<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Http\Controllers\EndLinkController;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(EndLinkController::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class EndLinkControllerTest extends EngineTestCase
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

    public function test_it_ends_the_link_from_a_page_of_this_journal_only(): void
    {
        $this->withExceptionHandling();

        $this->sharedLink($this->artifactId);

        ArtifactLinkLease::pause();

        $route = route('artifacts.links.end', $this->artifactId);

        $this->post($route, ['generation' => 1], ['Sec-Fetch-Site' => 'same-site'])->assertNotFound();
        $this->post($route, ['generation' => 1], ['Sec-Fetch-Site' => 'same-origin'])->assertRedirect();

        $this->assertTrue($this->linkOf($this->artifactId)->secret_digest->isEmpty());
    }
}
