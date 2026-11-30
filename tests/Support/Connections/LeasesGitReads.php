<?php

declare(strict_types=1);

namespace Tests\Support\Connections;

use App\Connections\Integrations\ConnectPolicies;
use App\Connections\Integrations\GrantBundle;
use App\Connections\Integrations\ImportAccounts;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationSecrets;
use App\Connections\Integrations\Values\InstanceBase;
use App\Http\Controllers\Connections\Integrations\GitReadController;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\ProjectImportReservations;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Seeding\TestJournal;

/**
 * A private import of the owner's GitLab account with a live transfer lease and a usable grant, whose clone reads
 * its repository through the journal's relay; the provider answers from its recording.
 */
trait LeasesGitReads
{
    use ArrangesConnectAttempts;

    private const string LEASED_REPOSITORY = 'https://gitlab.com/acme/platform/shop.git';

    private const string GRANT = 'grant-1';

    private string $sealedGrants = '';

    protected function tearDownLeasesGitReads(): void
    {
        if ($this->sealedGrants !== '') {
            new Filesystem()->deleteDirectory($this->sealedGrants);
        }
    }

    /**
     * The lease's id and the headers its clone sends with it.
     *
     * @return array{string, array<string, string>}
     */
    protected function leaseGitReads(TestJournal $journal): array
    {
        $journal->owner()->enrollContainedHost('Box', [base_path()])->playGitReadsOf('gitlab');
        $this->sealedGrants = sys_get_temp_dir().'/leased-git-reads-'.bin2hex(random_bytes(6));
        mkdir($this->sealedGrants, 0o700, true);
        config([
            'journal.files.places.integration-secrets' => $this->sealedGrants,
            'journal.integrations.secrets_key' => base64_encode(str_repeat('k', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES)),
        ]);
        $application = $this->connectApplication();
        $policy = $this->app->make(ConnectPolicies::class)
            ->policyFor('gitlab', InstanceBase::fromHttps('https://gitlab.com'), 'client-1', self::CALLBACK);
        $application->recordRegistration(
            'client-1',
            'client-1',
            '',
            'client-secret-1',
            $this->app->make(IntegrationApprovals::class)->approve($policy),
        );
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $account = IntegrationAccount::create($this->connectOwner(), $application, $authorization, 'ada', ['read_api'], self::GRANT);
        $grant = new GrantBundle('live-token', 'refresh-1', CarbonImmutable::now()->addHour()->getTimestamp(), ['read_api']);
        $this->app->make(IntegrationSecrets::class)->stage(self::GRANT, $application->id, 1, $grant);
        [$access, $repository] = $this->app->make(ImportAccounts::class)
            ->accessFor($this->connectOwner(), $account->id, self::LEASED_REPOSITORY);
        $import = $this->app->make(ProjectImportReservations::class)->reserve($this->connectOwner(), 'key-1', $repository, $access);
        [$lease, $token] = GitTransferLease::create(
            $import,
            ProjectImportBinding::findOfImport($import->id)[0]->repository_binding,
            1,
            CarbonImmutable::now(),
        );

        return [$lease->id, [GitReadController::LEASE_HEADER => $token, 'Git-Protocol' => 'version=2']];
    }
}
