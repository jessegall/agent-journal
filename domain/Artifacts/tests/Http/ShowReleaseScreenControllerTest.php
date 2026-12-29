<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use Domain\Artifacts\Http\Controllers\ShowReleaseScreenController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowReleaseScreenController::class)]
final class ShowReleaseScreenControllerTest extends EngineTestCase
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

    public function test_the_reviewer_sees_the_frozen_file_in_a_frame_behind_the_wall(): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->get(route('artifacts.releases.screen', [$release->id, 1]), $this->frame())
            ->assertOk()
            ->assertContent((string) Storage::disk('artifact-releases')->get("{$release->id}/1"))
            ->assertHeader('Content-Security-Policy')
            ->assertHeader('Connection-Allowlist', '()');
    }

    public function test_nobody_else_sees_it_nor_the_address_opened_by_hand(): void
    {
        $this->withExceptionHandling();

        $release = $this->readyRelease($this->artifactId);
        $route = route('artifacts.releases.screen', [$release->id, 1]);
        $file = (string) Storage::disk('artifact-releases')->get("{$release->id}/1");

        $this->assertStringNotContainsString($file, (string) $this->get($route)->getContent());
        $this->assertStringNotContainsString($file, (string) $this->get(route('artifacts.releases.screen', [$release->id, 9]), $this->frame())->getContent());

        $this->signIn($this->newActor());
        $this->assertStringNotContainsString($file, (string) $this->get($route, $this->frame())->getContent());
    }

    /**
     * The headers a frame of a page of the journal asks with.
     *
     * @return array<string, string>
     */
    private function frame(): array
    {
        return [
            'Sec-Fetch-Dest' => 'iframe',
            'Sec-Fetch-Site' => 'same-origin',
        ];
    }
}
