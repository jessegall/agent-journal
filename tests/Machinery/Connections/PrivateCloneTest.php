<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\GitReadRefused;
use App\Connections\Exceptions\IntegrationRefreshPending;
use App\Connections\Integrations\ImportAccounts;
use App\Connections\Integrations\IntegrationRevocations;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Projects\ProjectImport;
use App\Projects\ProjectCloneRuns;
use App\Projects\ProjectImportReservations;
use Carbon\CarbonImmutable;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A private import's clone runs through the journal's relay: its
 * remote is the relay, its one credential the attempt's lease token, no account token reaches the run, and a clone
 * whose lease a disconnect revoked publishes nothing.
 */
#[TestsMachinery(ProjectCloneRuns::class)]
final class PrivateCloneTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private const string REPOSITORY = 'https://gitlab.com/acme/platform/shop.git';

    private IntegrationAccount $account;

    private ProjectImport $import;

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.agents.session_journal_url' => 'http://journal.internal:8000']);
        $this->journal->owner()->enrollContainedHost('Box', [base_path()]);
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $this->account = IntegrationAccount::create($this->connectOwner(), $this->connectApplication(), $authorization, 'ada', ['read_api'], 'grant-1');
        [$access, $repository] = $this->app->make(ImportAccounts::class)->accessFor($this->connectOwner(), $this->account->id, self::REPOSITORY);
        $this->import = $this->app->make(ProjectImportReservations::class)->reserve($this->connectOwner(), 'key-1', $repository, $access);
    }

    public function test_the_clone_reads_through_the_relay_with_only_its_lease_token(): void
    {
        $run = json_encode($this->app->make(ProjectCloneRuns::class)->runOf($this->import, CarbonImmutable::now())->toArray(), JSON_THROW_ON_ERROR);
        $lease = GitTransferLease::query()->sole();

        $this->assertStringContainsString("http:\\/\\/journal.internal:8000\\/transfers\\/{$lease->id}\\/repository.git", $run);
        $this->assertStringContainsString('X-Journal-Transfer-Lease: ', $run);
        $this->assertStringContainsString('GIT_ALLOW_PROTOCOL=http', $run);
        $this->assertStringNotContainsString('gitlab.com', $run);
        $this->assertStringNotContainsString('grant-1', $run);
    }

    public function test_a_disconnected_account_starts_no_clone_and_a_revoked_lease_publishes_nothing(): void
    {
        $runs = $this->app->make(ProjectCloneRuns::class);
        $runs->runOf($this->import, CarbonImmutable::now());

        $this->app->make(IntegrationRevocations::class)->disconnect($this->account, 1, CarbonImmutable::now());

        $this->assertFalse(GitTransferLease::isPublishingPermitted($this->import->id, $this->import->attempt));
        $this->assertThrows(fn () => $runs->runOf($this->import, CarbonImmutable::now()), IntegrationRefreshPending::class);
    }

    public function test_a_private_import_needs_the_address_its_clone_reaches_the_journal_at(): void
    {
        config(['journal.agents.session_journal_url' => '']);
        $this->app->forgetInstance(ProjectCloneRuns::class);

        $this->assertThrows(fn () => $this->app->make(ProjectCloneRuns::class)->runOf($this->import, CarbonImmutable::now()), GitReadRefused::class);
    }
}
