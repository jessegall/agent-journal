<?php

declare(strict_types=1);

namespace Tests\Unit\Connections;

use App\Connections\Exceptions\DestinationRefused;
use App\Connections\Exceptions\IntegrationPolicyChanged;
use App\Connections\Integrations\Enums\AuthMechanism;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Connections\Integrations\IntegrationApprovals;
use App\Connections\Integrations\IntegrationDefinition;
use App\Connections\Integrations\IntegrationPolicy;
use App\Connections\Integrations\IntegrationTransport;
use App\Connections\Integrations\ModuleLoader;
use App\Connections\Integrations\Values\InstanceBase;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\Integrations\Values\Recipient;
use App\Files\Contracts\Files;
use App\Files\Enums\Place;
use App\Values\FilePath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Integration credentials go only where they were approved (doc 169 revision 5, sections 5, 8 and story book 24): the
 * policy names every recipient exactly, a use under a changed policy is refused before any credential is read, a
 * cleanup keeps its original recipient, and every request is pinned to a checked address.
 */
final class IntegrationPolicyTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_policy_names_each_recipient_with_its_method_address_and_mechanism(): void
    {
        $policy = $this->policyOf($this->gitlab(), 'https://gitlab.com');

        $token = $policy->recipient(RecipientPurpose::Token, 'token');
        $this->assertSame(['gitlab.com', 443, 'https://gitlab.com/oauth/token'], [$token->host, $token->port, $token->url()]);
        $this->assertSame(AuthMechanism::ClientSecretForm, $token->mechanism);
        $this->assertSame('https://gitlab.com/api/v4/user', $policy->recipient(RecipientPurpose::Identity, 'identity')->url());
        $this->assertSame(AuthMechanism::GitPassword, $policy->recipient(RecipientPurpose::Git, 'git')->mechanism);
    }

    public function test_changing_only_a_recipient_refuses_use_before_any_credential_is_read(): void
    {
        $approvals = $this->app->make(IntegrationApprovals::class);
        $approved = $approvals->approve($this->policyOf($this->gitlab(), 'https://gitlab.com'));
        $moved = $this->policyOf($this->gitlab(['auth' => ['token' => '{web}/oauth/other-token']]), 'https://gitlab.com');
        $read = 0;

        $this->assertThrows(fn () => $approvals->borrow($approved, $moved, function () use (&$read) {
            $read++;
        }), IntegrationPolicyChanged::class);
        $this->assertSame(0, $read);
    }

    public function test_changing_only_a_permission_or_a_code_digest_refuses_use_too(): void
    {
        $approvals = $this->app->make(IntegrationApprovals::class);
        $approved = $approvals->approve($this->policyOf($this->gitlab(), 'https://gitlab.com'));
        $scoped = $this->policyOf($this->gitlab(['capabilities' => ['repository.read', 'repository.write']]), 'https://gitlab.com');
        $recoded = $this->policyOf($this->gitlab(), 'https://gitlab.com', new ModuleDigests('manifest', 'other code'));

        $this->assertThrows(fn () => $approvals->borrow($approved, $scoped, fn () => null), IntegrationPolicyChanged::class);
        $this->assertThrows(fn () => $approvals->borrow($approved, $recoded, fn () => null), IntegrationPolicyChanged::class);
        $this->assertSame('used', $approvals->borrow($approved, $this->policyOf($this->gitlab(), 'https://gitlab.com'), fn () => 'used'));
    }

    public function test_a_cleanup_keeps_the_revoke_address_it_was_approved_with(): void
    {
        $approvals = $this->app->make(IntegrationApprovals::class);
        $approved = $approvals->approve($this->policyOf($this->gitlab(), 'https://gitlab.com'));
        $this->policyOf($this->gitlab(['auth' => ['revoke' => ['url' => '{web}/oauth/revoke-elsewhere']]]), 'https://gitlab.com');

        $revoke = $approvals->original($approved)->recipient(RecipientPurpose::Revoke, 'revoke');

        $this->assertSame('https://gitlab.com/oauth/revoke', $revoke->url());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedAddresses(): array
    {
        return [
            'loopback' => ['127.0.0.1'],
            'cloud metadata' => ['169.254.169.254'],
            'link-local' => ['169.254.10.1'],
            'unspecified' => ['0.0.0.0'],
            'an untrusted private network' => ['10.20.0.5'],
            'a shared network' => ['100.64.0.9'],
        ];
    }

    #[DataProvider('refusedAddresses')]
    public function test_a_request_never_reaches_a_refused_address(string $address): void
    {
        $recipient = $this->policyOf($this->gitlab(), "https://{$address}")->recipient(RecipientPurpose::Token, 'token');

        $this->assertThrows(fn () => $this->transport()->pinned($recipient), DestinationRefused::class);
    }

    public function test_ipv6_loopback_and_ipv4_inside_ipv6_are_refused(): void
    {
        foreach (['::1', '::ffff:127.0.0.1', 'fe80::1'] as $address) {
            $recipient = Recipient::fromSnapshot([
                'purpose' => 'token', 'name' => 'token', 'method' => 'POST', 'host' => $address, 'port' => 443,
                'url' => "https://[{$address}]/oauth/token", 'mechanism' => 'client-secret-form',
            ]);

            $this->assertThrows(fn () => $this->transport()->pinned($recipient), DestinationRefused::class);
        }
    }

    public function test_a_private_instance_is_reached_only_through_the_operator_s_exact_entry(): void
    {
        config()->set('journal.integrations.trusted_instances', [
            ['host' => '10.20.0.5', 'port' => 443, 'prefix' => '/tools/gitlab', 'network' => '10.20.0.0/16'],
        ]);
        $inside = $this->policyOf($this->gitlab(), 'https://10.20.0.5/tools/gitlab')->recipient(RecipientPurpose::Token, 'token');
        $otherPrefix = $this->policyOf($this->gitlab(), 'https://10.20.0.5/other')->recipient(RecipientPurpose::Token, 'token');
        $otherPort = $this->policyOf($this->gitlab(), 'https://10.20.0.5:8443/tools/gitlab')->recipient(RecipientPurpose::Token, 'token');

        $this->assertSame('10.20.0.5', $this->transport()->checkedAddress($inside));
        $this->assertThrows(fn () => $this->transport()->pinned($otherPrefix), DestinationRefused::class);
        $this->assertThrows(fn () => $this->transport()->pinned($otherPort), DestinationRefused::class);
    }

    public function test_the_journal_itself_is_never_a_recipient(): void
    {
        $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);
        $recipient = Recipient::fromSnapshot([
            'purpose' => 'identity', 'name' => 'identity', 'method' => 'GET', 'host' => $host, 'port' => 443,
            'url' => "https://{$host}/api/user", 'mechanism' => 'bearer-token',
        ]);

        $this->assertThrows(fn () => $this->transport()->pinned($recipient), DestinationRefused::class);
    }

    public function test_a_public_request_is_pinned_to_its_checked_address_with_no_redirect_or_proxy(): void
    {
        $recipient = $this->policyOf($this->gitlab(), 'https://93.184.216.34')->recipient(RecipientPurpose::Token, 'token');

        $options = $this->transport()->pinned($recipient)->getOptions();

        $this->assertSame(['93.184.216.34:443:93.184.216.34'], $options['curl'][CURLOPT_RESOLVE]);
        $this->assertFalse($options['allow_redirects']);
        $this->assertSame('', $options['proxy']);
        $this->assertTrue($options['verify']);
    }

    private function transport(): IntegrationTransport
    {
        return $this->app->make(IntegrationTransport::class);
    }

    private function policyOf(IntegrationDefinition $definition, string $base, ModuleDigests|null $digests = null): IntegrationPolicy
    {
        return IntegrationPolicy::of(
            $definition,
            $definition->addressesAt(InstanceBase::fromHttps($base)),
            'client-1',
            'https://callback.example/integrations/callback',
            $digests ?? new ModuleDigests('manifest', 'code'),
        );
    }

    /**
     * The shipped GitLab module with the given members merged in over its manifest.
     *
     * @param  array<string, mixed>  $changes
     */
    private function gitlab(array $changes = []): IntegrationDefinition
    {
        $manifest = $this->app->make(Files::class)->readJson(FilePath::in(Place::Project, 'integration/gitlab/'.ModuleLoader::MANIFEST));

        return IntegrationDefinition::fromManifest('gitlab', json_encode(array_replace_recursive($manifest, $changes), JSON_THROW_ON_ERROR));
    }
}
