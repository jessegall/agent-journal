<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Http\Controllers\IssueLinkController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(IssueLinkController::class)]
#[WritesRecords('a copy whose screens are made, which no command does yet')]
final class IssueLinkControllerTest extends EngineTestCase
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

    public function test_it_issues_the_link_and_answers_with_a_receipt_without_the_digest(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $digest = hash('sha256', 'the secret');

        $response = $this->post(route('artifacts.links.issue', $this->artifactId), [
            'releaseId' => $release->id,
            'manifestHash' => str_repeat('a', 64),
            'secretDigest' => $digest,
            'lifetime' => 30,
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ], ['Sec-Fetch-Site' => 'same-origin']);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($digest, $this->linkOf($this->artifactId)->secret_digest->get());
        $this->assertStringNotContainsString($digest, json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }
}
