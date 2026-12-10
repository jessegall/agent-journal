<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Support\Files\Enums\RootFolder;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Enums\CredentialServiceRefusal;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Fixtures\IntegrationFixtureBuilder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Entries\RouteEntryTestCase;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'credentials.operation')]
final class CredentialServiceControllerOperationPostTest extends RouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    private string $credentialsFolder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->credentialsFolder = $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
    }

    public function test_a_held_credential_reads_the_repositories_and_no_response_holds_the_token(): void
    {
        $held = $this->heldCredential();
        Http::fake(['api.github.com/user/repos*' => Http::response($this->recording('repositories.json'), 200)]);

        $response = $this->postJson($this->address('repositories'), [...$held->toArray(), 'page' => 1, 'perPage' => 10]);

        $response->assertOk()->assertJsonPath('repositories.0.fullName', 'octo-owner/shop');
        $this->assertStringNotContainsString(IntegrationFixtureBuilder::TOKEN, (string) $response->getContent());
        Http::assertSent(fn (Request $sent) => $sent->hasHeader('Authorization', 'Bearer '.IntegrationFixtureBuilder::TOKEN));
    }

    public function test_repository_pagination_is_validated_before_the_service_is_called(): void
    {
        $held = $this->heldCredential();
        Http::fake();

        $response = $this->postJson($this->address('repositories'), [...$held->toArray(), 'page' => 0]);

        $response->assertUnprocessable()->assertJsonValidationErrors(['page', 'perPage']);
        Http::assertNothingSent();
    }

    public function test_a_reference_nothing_seals_is_refused_with_its_code_and_github_is_never_called(): void
    {
        $held = new HeldCredentialData('k2-'.str_repeat('a', 26), $this->heldCredential()->owner);
        Http::fake();

        $response = $this->postJson($this->address('repositories'), [...$held->toArray(), 'page' => 1, 'perPage' => 10]);

        $response->assertUnprocessable()->assertHeader(CredentialServiceRefusal::HEADER, CredentialServiceRefusal::Unreadable->value);
        Http::assertNotSent(fn (Request $sent) => str_contains($sent->url(), 'github.com'));
    }

    public function test_a_token_github_refuses_is_refused_and_nothing_is_sealed(): void
    {
        $owner = $this->heldCredential()->owner;
        $sealedBefore = scandir($this->credentialsFolder);
        Http::fake(['api.github.com/*' => Http::response($this->recording('user-refused.json'), 401)]);

        $response = $this->postJson($this->address('seal'), ['token' => 'gho_refused', 'owner' => $owner]);

        $response->assertUnprocessable()->assertHeader(CredentialServiceRefusal::HEADER, CredentialServiceRefusal::TokenRefused->value);
        $this->assertSame($sealedBefore, scandir($this->credentialsFolder));
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $held = $this->heldCredential();

        return RouteCall::as(Caller::Public)
            ->parameters(['operation' => 'erase'])
            ->payload($held->toArray());
    }

    private function heldCredential(): HeldCredentialData
    {
        $integrations = $this->journal->owner()->fixtures(IntegrationFixtureBuilder::class)->githubAccount('Owner');

        return HeldCredentialData::ofAccount($integrations->githubAccountOf('Owner'));
    }

    private function recording(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__)."/Fixtures/Github/{$file}");
    }

    private function address(string $operation): string
    {
        return route('credentials.operation', ['operation' => $operation]);
    }
}
