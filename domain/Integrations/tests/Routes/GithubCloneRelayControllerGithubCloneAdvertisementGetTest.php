<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'integrations.github-clone-advertisement')]
final class GithubCloneRelayControllerGithubCloneAdvertisementGetTest extends RouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    private const string CREDENTIAL = 'one-clone-credential';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
        Queue::fake();
    }

    public function test_the_running_clones_credential_reads_githubs_refs_with_the_owners_token(): void
    {
        $import = $this->cloningImport();
        Http::fake(['github.com/*' => Http::response('001e-advertised-refs', 200)]);

        $response = $this->withToken(self::CREDENTIAL)->get($this->address($import->id));

        $response->assertOk();
        $this->assertSame('001e-advertised-refs', $response->streamedContent());
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://github.com/octo-owner/shop.git/info/refs')
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('x-access-token:'.IntegrationFixtureBuilder::TOKEN)));
    }

    public function test_another_credential_reads_nothing(): void
    {
        $import = $this->cloningImport();
        Http::fake();

        $this->withToken('stolen')->get($this->address($import->id))->assertUnauthorized();

        Http::assertNothingSent();
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $import = $this->cloningImport();
        Http::fake(['github.com/*' => Http::response('', 200)]);

        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer '.self::CREDENTIAL])
            ->parameters(['import' => $import->id, 'service' => 'git-upload-pack']);
    }

    private function cloningImport(): GithubImport
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');

        return $integrations->githubImport('Owner', 'octo-owner/shop', self::CREDENTIAL);
    }

    private function address(string $importId): string
    {
        return route('integrations.github-clone-advertisement', ['import' => $importId, 'service' => 'git-upload-pack']);
    }
}
