<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Http;

use App\Models\User;
use Domain\Artifacts\Http\Controllers\ShowLinkController;
use Domain\Artifacts\Tests\Support\SharesByLink;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowLinkController::class)]
final class ShowLinkControllerTest extends EngineTestCase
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

        $this->fakeSecrets();

        $this->person = $this->actor();
        [, $this->artifactId] = $this->publishedScreen();

        $this->signIn($this->person);
    }

    public function test_it_gives_the_whole_link_to_a_person_until_the_link_ends(): void
    {
        $this->lease();

        $secret = str_repeat('a', 43);

        $this->shareWithSecret($secret, 0);

        $this->assertStringNotContainsString($secret, json_encode($this->linkOf($this->artifactId), JSON_THROW_ON_ERROR));
        $shown = $this->show()->assertExactJson(['link' => self::ORIGIN."/view#{$secret}"]);

        $this->assertStringContainsString('no-store', (string) $shown->headers->get('Cache-Control'));
        $this->assertStringNotContainsString($secret, json_encode(session()->all(), JSON_THROW_ON_ERROR));
        $this->assertDatabaseMissing('request_log_entries', ['path' => "/artifacts/{$this->artifactId}/links/show"]);

        $this->post(route('artifacts.links.end', $this->artifactId), ['generation' => 1], [
            'Sec-Fetch-Site' => 'same-origin',
        ]);

        $this->show()->assertExactJson(['link' => null]);
    }

    public function test_it_answers_no_agent_as_one_has_no_session_to_ask_with(): void
    {
        $agent = $this->agentActor();

        Auth::forgetGuards();

        $this->asActor($agent, fn () => $this->assertThrows(fn () => $this->show(), AuthenticationException::class));
    }

    public function test_a_secret_that_no_longer_opens_gives_no_link(): void
    {
        $this->lease();
        $this->shareWithSecret(str_repeat('a', 43), 0);
        $this->fakeSecrets();

        $this->show()->assertExactJson(['link' => null]);
    }

    /**
     * Issues a link whose secret is kept, so it can be shown.
     */
    private function shareWithSecret(string $secret, int $generation): void
    {
        $release = $this->readyRelease($this->artifactId);

        $this->post(route('artifacts.links.issue', $this->artifactId), [
            'releaseId' => $release->id,
            'manifestHash' => $release->manifest_hash->get(),
            'secretDigest' => hash('sha256', $secret),
            'secret' => $secret,
            'lifetime' => 7,
            'generation' => $generation,
            'operationId' => (string) Str::uuid(),
        ], ['Sec-Fetch-Site' => 'same-origin'])->assertSessionHasNoErrors();
    }

    /**
     * Asks for the whole link.
     */
    private function show(): TestResponse
    {
        return $this->post(route('artifacts.links.show', $this->artifactId), [], ['Sec-Fetch-Site' => 'same-origin']);
    }
}
