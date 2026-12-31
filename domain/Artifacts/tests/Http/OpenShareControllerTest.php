<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\OpenShareController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(OpenShareController::class)]
final class OpenShareControllerTest extends EngineTestCase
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

        $person = $this->actor();

        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($person);
    }

    public function test_the_old_address_leads_to_the_version_with_share_open(): void
    {
        $this->get(route('artifacts.share', [$this->artifactId, 1]))
            ->assertRedirect(route('artifacts.version', [$this->artifactId, 1]));
    }

    public function test_it_finds_nothing_for_a_version_that_is_not_there(): void
    {
        $this->withExceptionHandling();

        $this->get(route('artifacts.share', [$this->artifactId, 9]))->assertNotFound();
    }
}
