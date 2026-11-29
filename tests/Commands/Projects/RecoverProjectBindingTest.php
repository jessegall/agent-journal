<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Models\Projects\Host;
use App\Projects\Commands\RecoverProjectBinding\RecoverProjectBindingCommand;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\CommitsHookRows;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A relay that redeemed a line but lost the reply gets its binding back by a call signed with its credential; any
 * other caller gets one generic failure.
 */
#[TestsCommand(RecoverProjectBindingCommand::class)]
final class RecoverProjectBindingTest extends TestCase
{
    use CommitsHookRows;
    use ConnectsProjects;

    private const string UNRECOVERABLE = 'This connection cannot be recovered.';

    private const array TABLES = [
        'connection_audits', 'project_invitations', 'install_attempts', 'project_bindings', 'project_environments',
        'projects', 'agent_runtimes', 'agents', 'hosts', 'settings_records', 'users',
    ];

    private const string TARGET = '/api/project-connections/recover';

    private const string INSTALLATION_SECRET = 'installation-secret-aaaaaaaaaaaaaaaa';

    public function test_a_relay_that_lost_its_reply_gets_the_same_identifiers_back(): void
    {
        $this->issueLine('the-code');
        $redeemed = $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated();

        $recovered = $this->recover($this->relayCredential(self::INSTALLATION_SECRET), self::INSTALLATION_SECRET)->assertOk();

        foreach (['hostId', 'projectId', 'bindingId'] as $identifier) {
            $this->assertSame($redeemed->json($identifier), $recovered->json($identifier));
        }
    }

    public function test_a_replayed_call_id_is_refused(): void
    {
        $this->issueLine('the-code');
        $this->redeemLine('the-code', self::INSTALLATION_SECRET)->assertCreated();
        $callId = (string) Str::uuid();

        $this->recover($this->relayCredential(self::INSTALLATION_SECRET), self::INSTALLATION_SECRET, $callId)->assertOk();
        $this->assertGeneric($this->recover($this->relayCredential(self::INSTALLATION_SECRET), self::INSTALLATION_SECRET, $callId));
    }

    public function test_a_strangers_installation_secret_an_unknown_installation_secret_and_a_revoked_host_get_the_generic_failure(): void
    {
        $this->issueLine('code-one');
        $this->issueLine('code-two');
        $this->redeemLine('code-one', self::INSTALLATION_SECRET)->assertCreated();
        $this->redeemLine('code-two', 'installation-secret-bbbbbbbbbbbbbbbb')->assertCreated();

        $this->assertGeneric($this->recover($this->relayCredential('installation-secret-bbbbbbbbbbbbbbbb'), self::INSTALLATION_SECRET));
        $this->assertGeneric($this->recover($this->relayCredential(self::INSTALLATION_SECRET), 'installation-secret-unknownunknown'));
        $this->assertGeneric($this->recover('a-credential-nobody-holds-'.str_repeat('x', 16), self::INSTALLATION_SECRET));

        Host::query()->where('credential_hash', Host::digestOf($this->relayCredential(self::INSTALLATION_SECRET)))->sole()
            ->revokeAt(CarbonImmutable::now());
        $this->assertGeneric($this->recover($this->relayCredential(self::INSTALLATION_SECRET), self::INSTALLATION_SECRET));
    }

    private function recover(string $credential, string $installationSecret, string|null $callId = null): TestResponse
    {
        return $this->signedRelayCall(
            $credential,
            self::TARGET,
            ['installationSecret' => $installationSecret],
            $callId ?? (string) Str::uuid(),
        );
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertGeneric(TestResponse $response): void
    {
        $response->assertNotFound()->assertJsonPath('message', self::UNRECOVERABLE);
    }
}
