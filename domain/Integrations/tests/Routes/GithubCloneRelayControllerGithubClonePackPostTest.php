<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Support\Files\Enums\Place;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtures;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Files\UsesTemporaryPlaces;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-clone-pack')]
final class GithubCloneRelayControllerGithubClonePackPostTest extends RouteEntryTestCase
{
    use UsesTemporaryPlaces;

    private const string CREDENTIAL = 'one-clone-credential';

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeInTemporaryFolder(Place::IntegrationCredentials);
        Queue::fake();
    }

    public function test_the_running_clones_credential_streams_githubs_pack_back(): void
    {
        $import = $this->cloningImport();
        Http::fake(['github.com/*' => Http::response('PACK-bytes', 200)]);

        $response = $this->sendPack($import->id, self::CREDENTIAL);

        $response->assertOk();
        $this->assertSame('PACK-bytes', $response->streamedContent());
        Http::assertSent(fn (Request $request) => $request->url() === 'https://github.com/octo-owner/shop.git/git-upload-pack' && $request->body() === '0032want'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('x-access-token:'.IntegrationFixtures::TOKEN)));
    }

    public function test_another_credential_reads_nothing(): void
    {
        $import = $this->cloningImport();
        Http::fake();

        $this->sendPack($import->id, 'stolen')->assertUnauthorized();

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
            ->parameters(['import' => $import->id])
            ->payload([]);
    }

    private function cloningImport(): GithubImport
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtures::class)->githubAccount('Owner');

        return $integrations->githubImport('Owner', 'octo-owner/shop', self::CREDENTIAL);
    }

    private function sendPack(string $importId, string $credential): TestResponse
    {
        $server = ['HTTP_AUTHORIZATION' => "Bearer {$credential}", 'CONTENT_TYPE' => 'application/x-git-upload-pack-request'];

        return $this->call('POST', $this->address($importId), server: $server, content: '0032want');
    }

    private function address(string $importId): string
    {
        return route('integrations.github-clone-pack', ['import' => $importId]);
    }
}
