<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\IntegrationSecretRefused;
use App\Connections\Integrations\Enums\AttemptPhase;
use App\Connections\Integrations\Enums\CandidateStatus;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\IntegrationCandidates;
use App\Connections\Integrations\IntegrationSecrets;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationCandidate;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Integration credentials are sealed under a reference the server made: a sealed file opens only for its own reference, registration and generation, a bundle never travels in a
 * job, and after a crash a complete file is taken up again while a missing one ends the attempt uncertain.
 */
#[TestsMachinery(IntegrationSecrets::class)]
final class IntegrationSecretsTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/integration-secrets-'.bin2hex(random_bytes(6));
        mkdir($this->root, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->root,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_sealed_bundle_opens_only_for_its_own_reference_registration_and_generation(): void
    {
        $secrets = $this->app->make(IntegrationSecrets::class);
        $secrets->stage('grant-one', 'application-1', 1, $this->grant());

        $this->assertSame('access-token', $secrets->read('grant-one', 'application-1', 1)->accessToken);
        $this->assertThrows(fn () => $secrets->read('grant-one', 'application-2', 1), IntegrationSecretRefused::class);
        $this->assertThrows(fn () => $secrets->read('grant-one', 'application-1', 2), IntegrationSecretRefused::class);
        $this->assertStringNotContainsString('access-token', (string) file_get_contents("{$this->root}/grant-one"));
    }

    public function test_a_bundle_is_never_written_over_and_never_serialized(): void
    {
        $secrets = $this->app->make(IntegrationSecrets::class);
        $secrets->stage('grant-one', 'application-1', 1, $this->grant());

        $this->assertThrows(fn () => $secrets->stage('grant-one', 'application-1', 1, $this->grant()));
        $this->assertThrows(fn () => serialize($this->grant()), IntegrationSecretRefused::class);
        $this->assertStringNotContainsString('access-token', print_r($this->grant(), true));
    }

    public function test_after_a_crash_a_complete_sealed_file_is_taken_up_again(): void
    {
        [$attempt, $candidate] = $this->exchanging();
        $this->app->make(IntegrationSecrets::class)->stage($candidate->reserved_secret_ref, $attempt->application_id, IntegrationCandidates::CANDIDATE_GENERATION, $this->grant());

        $this->app->make(IntegrationCandidates::class)->recover($candidate, $attempt);

        $this->assertSame(CandidateStatus::Staged, $candidate->fresh()?->status);
        $this->assertSame(AttemptPhase::Exchanging, $attempt->fresh()?->phase);
    }

    public function test_after_a_crash_with_nothing_written_the_attempt_ends_uncertain_and_its_code_is_not_used_again(): void
    {
        [$attempt, $candidate] = $this->exchanging();

        $this->app->make(IntegrationCandidates::class)->recover($candidate, $attempt);

        $this->assertSame(AttemptPhase::Uncertain, $attempt->fresh()?->phase);
        $this->assertSame(CandidateStatus::Cleanup, $candidate->fresh()?->status);
    }

    /**
     * @return array{ConnectAttempt, IntegrationCandidate}
     */
    private function exchanging(): array
    {
        $attempt = $this->connectAttempt('request-1');
        $attempt->bindBrowser(hash('sha256', 'browser'));
        $attempt->awaitConsent(hash('sha256', 'state'), hash('sha256', 'browser'), 'verifier-ref');
        $candidate = $this->app->make(IntegrationCandidates::class)->reserve($attempt, 'digest');
        $attempt->startExchanging(hash('sha256', 'state'), hash('sha256', 'browser'), 'claim-1', CarbonImmutable::now());

        return [$attempt, $candidate];
    }

    private function grant(): GrantBundle
    {
        return new GrantBundle('access-token', 'refresh-token', 1_900_000_000, ['read_repository']);
    }
}
