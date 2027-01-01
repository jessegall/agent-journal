<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Http\Controllers\IssueLinkController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(IssueLinkController::class)]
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
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => $digest,
            'lifetime' => 30,
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ], ['Sec-Fetch-Site' => 'same-origin']);

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($digest, $this->linkOf($this->artifactId)->secret_digest->get());
        $this->assertStringNotContainsString($digest, json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    #[TestWith([null])]
    #[TestWith([['invalid']])]
    public function test_it_refuses_a_malformed_secret(mixed $secret): void
    {
        $this->withExceptionHandling();
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $response = $this->postJson(route('artifacts.links.issue', $this->artifactId), [
            'releaseId' => $release->id,
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => hash('sha256', 'the secret'),
            'secret' => $secret,
            'lifetime' => 30,
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ], ['Sec-Fetch-Site' => 'same-origin']);

        $response->assertUnprocessable()->assertJsonValidationErrors('secret');
    }

    public function test_it_takes_90_days_and_refuses_any_other_number_of_days(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $asked = [
            'releaseId' => $release->id,
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => hash('sha256', 'the secret'),
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ];
        $route = route('artifacts.links.issue', $this->artifactId);

        $this->post($route, [
            ...$asked,
            'lifetime' => 90,
        ], ['Sec-Fetch-Site' => 'same-origin'])
            ->assertSessionHasNoErrors();

        $link = $this->linkOf($this->artifactId);
        $this->assertSame(90, (int) round($link->issued_at->diffInDays($link->expires_at)));

        $this->expectException(ValidationException::class);
        $this->post($route, [
            ...$asked,
            'lifetime' => 60,
        ], ['Sec-Fetch-Site' => 'same-origin']);
    }

    public function test_a_second_press_with_another_password_is_not_answered_as_the_first(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);
        $asked = [
            'releaseId' => $release->id,
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => hash('sha256', 'the secret'),
            'lifetime' => 7,
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ];
        $route = route('artifacts.links.issue', $this->artifactId);
        $digest = hash('sha256', 'the key');

        $this->post($route, [...$asked, 'passwordDigest' => $digest], ['Sec-Fetch-Site' => 'same-origin'])
            ->assertSessionHasNoErrors();

        $this->assertSame($digest, $this->linkOf($this->artifactId)->password_digest->get());

        $this->expectException(LinkRefused::class);
        $this->post($route, [
            ...$asked,
            'passwordDigest' => hash('sha256', 'another key'),
        ], ['Sec-Fetch-Site' => 'same-origin']);
    }

    public function test_a_link_that_never_ends_has_no_end_and_is_marked_so(): void
    {
        $this->lease();

        $release = $this->readyRelease($this->artifactId);

        $this->post(route('artifacts.links.issue', $this->artifactId), [
            'releaseId' => $release->id,
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => hash('sha256', 'the secret'),
            'lifetime' => 0,
            'generation' => 0,
            'operationId' => '0b8f7b0e-6a1c-4b39-9c11-1c7f6f0e2a10',
        ], ['Sec-Fetch-Site' => 'same-origin'])->assertSessionHasNoErrors();

        $link = $this->linkOf($this->artifactId);
        $this->assertTrue($link->never_ends);
        $this->assertNull($link->expires_at);
    }
}
