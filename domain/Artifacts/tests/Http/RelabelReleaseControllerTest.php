<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\RelabelReleaseController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RelabelReleaseController::class)]
final class RelabelReleaseControllerTest extends EngineTestCase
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

    public function test_it_saves_the_words_and_refuses_one_that_is_too_long(): void
    {
        $release = $this->readyRelease($this->artifactId);
        $route = route('artifacts.releases.labels', [$this->artifactId, $release->id]);
        $own = ['Sec-Fetch-Site' => 'same-origin'];

        $this->post($route, [
            'title' => 'Payments',
            'captions' => ['First'],
        ], $own)->assertRedirect();

        $this->assertSame('Payments', $release->refresh()->title);

        $this->withExceptionHandling();

        $this->post($route, [
            'title' => str_repeat('a', 81),
            'captions' => ['First'],
        ], $own)->assertSessionHasErrors('title');
    }
}
