<?php

declare(strict_types=1);

namespace Tests\Machinery\Connections;

use App\Connections\Exceptions\GitReadRefused;
use App\Connections\Integrations\Enums\GitOperation;
use App\Connections\Integrations\GitReadRequest;
use App\Connections\Integrations\GitRepositoryAccess;
use App\Connections\Integrations\ImportAccounts;
use App\Connections\Integrations\IntegrationRevocations;
use App\Models\Connections\ExternalAuthorization;
use App\Models\Connections\GitTransferLease;
use App\Models\Connections\IntegrationAccount;
use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\ProjectImportReservations;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Tests\Support\Connections\ArrangesConnectAttempts;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A private transfer reads only its leased repository: a bridge's
 * request is narrowed to a clone's discovery and negotiation, its lease holds only for its own host and attempt, and a
 * disconnect or a new attempt leaves it no authority before any credential is read.
 */
#[TestsMachinery(GitRepositoryAccess::class)]
final class GitReadTest extends TestCase
{
    use ArrangesConnectAttempts;
    use RefreshHookDatabase;

    private const string REPOSITORY = 'https://gitlab.com/acme/platform/shop.git';

    private IntegrationAccount $account;

    private ProjectImport $import;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->enrollContainedHost('Box', [base_path()]);
        $authorization = ExternalAuthorization::create($this->connectOwner(), 'https://gitlab.com', 'client-1', '42', ExternalAuthorization::NO_TENANT);
        $this->account = IntegrationAccount::create($this->connectOwner(), $this->connectApplication(), $authorization, 'ada', ['read_api'], 'grant-1');
        [$access, $repository] = $this->app->make(ImportAccounts::class)->accessFor($this->connectOwner(), $this->account->id, self::REPOSITORY);
        $this->import = $this->app->make(ProjectImportReservations::class)->reserve($this->connectOwner(), 'key-1', $repository, $access);
    }

    public function test_a_bridge_asks_only_a_clones_discovery_or_negotiation(): void
    {
        $discovery = GitReadRequest::from(Request::create('/x?service=git-upload-pack', 'GET', server: ['HTTP_GIT_PROTOCOL' => 'version=2']), 'info/refs');
        $negotiation = GitReadRequest::from(Request::create('/x', 'POST', server: ['CONTENT_TYPE' => 'application/x-git-upload-pack-request'], content: '0000'), 'git-upload-pack');

        $this->assertSame([GitOperation::Discovery, 'version=2'], [$discovery->operation, $discovery->protocol]);
        $this->assertSame([GitOperation::UploadPack, '0000'], [$negotiation->operation, $negotiation->body]);
        $this->assertThrows(fn () => GitReadRequest::from(Request::create('/x?service=git-receive-pack', 'GET'), 'info/refs'), GitReadRefused::class);
        $this->assertThrows(fn () => GitReadRequest::from(Request::create('/x', 'POST', content: '0000'), 'git-upload-pack'), GitReadRefused::class);
        $this->assertThrows(fn () => GitReadRequest::from(Request::create('/x', 'GET'), 'git-receive-pack'), GitReadRefused::class);
    }

    public function test_a_gzipped_negotiation_is_unpacked_and_one_that_is_no_gzip_refused(): void
    {
        $packed = ['CONTENT_TYPE' => 'application/x-git-upload-pack-request', 'HTTP_CONTENT_ENCODING' => 'gzip'];

        $negotiation = GitReadRequest::from(Request::create('/x', 'POST', server: $packed, content: (string) gzencode('0000')), 'git-upload-pack');

        $this->assertSame('0000', $negotiation->body);
        $this->assertThrows(fn () => GitReadRequest::from(Request::create('/x', 'POST', server: $packed, content: '0000'), 'git-upload-pack'), GitReadRefused::class);
    }

    public function test_a_lease_reads_only_its_repository_and_a_redelivery_takes_its_token_over(): void
    {
        $now = CarbonImmutable::now();
        [$issued, $token] = $this->issue($now);
        $lease = GitTransferLease::findLive($issued->id, $token, $now);

        $this->assertSame(self::REPOSITORY.'/info/refs?service=git-upload-pack', $this->app->make(GitRepositoryAccess::class)->addressFor($lease, GitOperation::Discovery));
        $this->assertThrows(fn () => GitTransferLease::findLive($issued->id, 'another-token', $now), GitReadRefused::class);
        $this->assertThrows(fn () => GitTransferLease::findLive($issued->id, $token, $now->addMinutes(16)), GitReadRefused::class);

        [, $redelivered] = $this->issue($now);

        $this->assertThrows(fn () => GitTransferLease::findLive($issued->id, $token, $now), GitReadRefused::class);
        $this->assertSame($issued->id, GitTransferLease::findLive($issued->id, $redelivered, $now)->id);
    }

    public function test_a_disconnect_leaves_the_transfer_no_authority(): void
    {
        $now = CarbonImmutable::now();
        [$lease, $token] = $this->issue($now);

        $this->app->make(IntegrationRevocations::class)->disconnect($this->account, 1, $now);

        $this->assertThrows(fn () => GitTransferLease::findLive($lease->id, $token, $now), GitReadRefused::class);
        $this->assertFalse(GitTransferLease::isPublishingPermitted($this->import->id, $this->import->attempt));
        $this->assertThrows(fn () => $this->issue($now), GitReadRefused::class);
    }

    public function test_a_new_attempt_makes_the_earlier_lease_stale(): void
    {
        $now = CarbonImmutable::now();
        [$issued, $token] = $this->issue($now);
        $lease = GitTransferLease::findLive($issued->id, $token, $now);
        $this->import->recordFailure('network unreachable');
        $this->import->nextAttempt();

        $this->assertThrows(fn () => $this->app->make(GitRepositoryAccess::class)->addressFor($lease, GitOperation::UploadPack), GitReadRefused::class);
    }

    /**
     * @return array{GitTransferLease, string}
     */
    private function issue(CarbonImmutable $now): array
    {
        return GitTransferLease::create($this->import, ProjectImportBinding::findOfImport($this->import->id)[0]->repository_binding, 1, $now);
    }
}
