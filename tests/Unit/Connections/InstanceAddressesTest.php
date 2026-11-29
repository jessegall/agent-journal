<?php

declare(strict_types=1);

namespace Tests\Unit\Connections;

use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Integrations\IntegrationDefinition;
use App\Connections\Integrations\IntegrationRegistry;
use App\Connections\Integrations\ModuleLoader;
use App\Connections\Integrations\Values\InstanceBase;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Values\FilePath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A connection's addresses are resolved once from the base the owner chose (doc 169 revision 5, section 4 and story
 * book 25): the hosted service at exactly its default base, a self-hosted installation with its own prefix otherwise,
 * and every endpoint only appends to those roots.
 */
final class InstanceAddressesTest extends TestCase
{
    public function test_hosted_github_uses_the_separate_api_origin_of_its_manifest(): void
    {
        $github = $this->definition('github');
        $addresses = $github->addressesAt(InstanceBase::fromHttps('https://GitHub.com/'));

        $this->assertTrue($addresses->isHosted);
        $this->assertSame('https://api.github.com/user', $addresses->url($github->identity->endpoint));
        $this->assertSame('https://github.com/login/oauth/authorize', $addresses->url($github->auth->authorizeEndpoint));
    }

    public function test_github_enterprise_takes_its_api_under_api_v3_of_its_own_address(): void
    {
        $github = $this->definition('github');
        $addresses = $github->addressesAt(InstanceBase::fromHttps('https://code.example.org'));

        $this->assertFalse($addresses->isHosted);
        $this->assertSame('https://code.example.org/api/v3/user', $addresses->url($github->identity->endpoint));
        $this->assertSame('https://code.example.org/login/oauth/authorize', $addresses->url($github->auth->authorizeEndpoint));
        $this->assertSame('https://code.example.org', $addresses->url($github->issuer));
    }

    public function test_gitlab_keeps_the_path_prefix_of_a_relative_installation(): void
    {
        $gitlab = $this->definition('gitlab');
        $addresses = $gitlab->addressesAt(InstanceBase::fromHttps('https://dev.example.org/tools/gitlab/'));

        $this->assertSame('https://dev.example.org/tools/gitlab/oauth/authorize', $addresses->url($gitlab->auth->authorizeEndpoint));
        $this->assertSame('https://dev.example.org/tools/gitlab/api/v4/user', $addresses->url($gitlab->identity->endpoint));
        $this->assertSame('https://dev.example.org/tools/gitlab', $addresses->url($gitlab->git->base));
    }

    public function test_hosted_only_linear_never_takes_another_address(): void
    {
        $linear = $this->definition('linear');

        $this->assertFalse($linear->addresses->supportsSelfHosting());
        $this->assertTrue($linear->addressesAt(InstanceBase::fromHttps('https://linear.app'))->isHosted);
        $this->assertThrows(
            fn () => $linear->addressesAt(InstanceBase::fromHttps('https://linear.example.org')),
            InstanceAddressRefused::class,
        );
    }

    public function test_a_third_party_module_declares_its_own_endpoints_with_their_closing_slashes(): void
    {
        $manifest = [
            ...$this->manifestOf('gitlab'),
            'key' => 'sentry',
            'label' => 'Sentry',
            'addresses' => [
                'defaultBase' => 'https://sentry.io',
                'hosted' => ['web' => '{base}', 'api' => '{base}/api/0'],
                'selfHosted' => ['web' => '{base}', 'api' => '{base}/api/0'],
            ],
            'auth' => [...$this->manifestOf('gitlab')['auth'], 'authorize' => '{web}/oauth/authorize/', 'token' => '{web}/oauth/token/'],
            'identity' => ['profile' => 'json_get', 'endpoint' => '{api}/', 'bindings' => ['subject' => '/user/id', 'label' => '/user/name']],
        ];
        unset($manifest['git']);
        $sentry = IntegrationDefinition::fromManifest('sentry', json_encode($manifest, JSON_THROW_ON_ERROR));

        $addresses = $sentry->addressesAt(InstanceBase::fromHttps('https://errors.example.org:8443/sentry'));

        $this->assertSame('https://errors.example.org:8443/sentry/oauth/token/', $addresses->url($sentry->auth->tokenEndpoint));
        $this->assertSame('https://errors.example.org:8443/sentry/api/0/', $addresses->url($sentry->identity->endpoint));
    }

    public function test_a_placeholder_is_encoded_on_its_own_and_cannot_leave_its_path(): void
    {
        $github = $this->definition('github');
        $addresses = $github->addressesAt(InstanceBase::fromHttps('https://github.com'));

        $this->assertSame(
            'https://api.github.com/applications/a%2F..%2Fadmin/grant',
            $addresses->url($github->auth->revoke->endpoint, ['client_id' => 'a/../admin']),
        );
        $this->assertThrows(fn () => $addresses->url($github->auth->revoke->endpoint), InstanceAddressRefused::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedBases(): array
    {
        return [
            'plain http' => ['http://git.example.org'],
            'a user name' => ['https://someone@git.example.org'],
            'a query' => ['https://git.example.org/?next=/'],
            'a fragment' => ['https://git.example.org/#top'],
            'a climb out of the prefix' => ['https://git.example.org/tools/../admin'],
            'an encoded slash' => ['https://git.example.org/tools%2Fadmin'],
            'a host that is not plain' => ['https://git_example.org'],
            'no host' => ['https:///tools'],
        ];
    }

    #[DataProvider('refusedBases')]
    public function test_an_address_that_is_not_a_plain_https_root_is_refused(string $address): void
    {
        $this->assertThrows(fn () => InstanceBase::fromHttps($address), InstanceAddressRefused::class);
    }

    public function test_a_base_keeps_a_port_other_than_443_and_drops_the_default_one(): void
    {
        $this->assertSame('https://git.example.org:8443', InstanceBase::fromHttps('https://git.example.org:8443')->root);
        $this->assertSame('https://git.example.org', InstanceBase::fromHttps('https://git.example.org:443/')->root);
    }

    private function definition(string $key): IntegrationDefinition
    {
        return $this->app->make(IntegrationRegistry::class)->get($key)->definition;
    }

    /**
     * @return array<string, mixed>
     */
    private function manifestOf(string $key): array
    {
        return $this->app->make(Files::class)->readJson(FilePath::in(Place::Project, "integration/{$key}/".ModuleLoader::MANIFEST));
    }
}
