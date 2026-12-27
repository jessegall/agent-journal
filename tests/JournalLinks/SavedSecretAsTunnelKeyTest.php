<?php

declare(strict_types=1);

namespace Tests\JournalLinks;

use Domain\JournalLinks\Http\Controllers\SignInToTunnelController;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SignInToTunnelController::class)]
final class SavedSecretAsTunnelKeyTest extends EngineTestCase
{
    use SeedsSecrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_a_saved_secret_of_the_owner_becomes_the_key(): void
    {
        $this->actingOwner();

        $token = $this->savedSecret('saved-key')->token();

        $this->post($this->address(), ['keys' => ['authtoken' => $token]])->assertSessionHasNoErrors();

        $this->assertSame('saved-key', $this->keyOf(JournalTunnel::of('ngrok')));
    }

    public function test_a_secret_that_is_gone_is_refused(): void
    {
        $this->withExceptionHandling();

        $this->actingOwner();

        $secret = $this->savedSecret('saved-key');

        $this->dispatch(new DeleteSecretCommand($secret->id));

        $this->post($this->address(), ['keys' => ['authtoken' => $secret->token()]])
            ->assertSessionHasErrors('authtoken');

        $this->assertDatabaseCount('journal_tunnels', 0);
    }

    /**
     * Where the sign-in of ngrok is sent.
     */
    private function address(): string
    {
        return route('journal-tunnels.sign-in', 'ngrok');
    }

    /**
     * The key the tunnel is opened with.
     */
    private function keyOf(JournalTunnel $tunnel): string
    {
        return $this->app->make(TunnelKeySafe::class)->open($tunnel);
    }
}
