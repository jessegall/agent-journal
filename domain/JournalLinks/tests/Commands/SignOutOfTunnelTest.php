<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Commands\SignOutOfTunnel\SignOutOfTunnelCommand;
use Domain\JournalLinks\Models\JournalTunnel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\FakeSecretStorage;

/**
 * What becomes of a sign-in nobody uses any more, at its service and here.
 */
#[CommandTest(SignOutOfTunnelCommand::class)]
final class SignOutOfTunnelTest extends EngineTestCase
{
    private const string LOGOUT = 'https://tunler.example/_tunler/logout';

    private FakeSecretStorage $secrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();

        $this->secrets = $this->fakeSecrets();
    }

    public function test_the_secret_made_for_the_journal_ends_at_tunler_and_is_erased_here(): void
    {
        Http::fake([self::LOGOUT => Http::response(status: 204)]);

        $reference = $this->signedIn('made-for-the-journal', isKeyShared: false)->key_reference->get();

        $this->dispatch(new SignOutOfTunnelCommand('tunler'));

        $tunnel = JournalTunnel::of('tunler');

        $this->assertFalse($tunnel->isSignedIn());
        $this->assertTrue($tunnel->username->isEmpty());
        $this->assertTrue($tunnel->key_reference->isEmpty());
        $this->assertFalse($this->secrets->holds($reference));

        Http::assertSentCount(1);

        Http::assertSent(static fn (Request $request): bool => (
            $request->method() === 'POST'
            && $request->url() === self::LOGOUT
            && $request->hasHeader('X-Tunler-Secret', 'made-for-the-journal')
        ));
    }

    public function test_a_secret_that_is_used_elsewhere_too_is_only_erased_here(): void
    {
        Http::fake();

        $reference = $this->signedIn('pasted', isKeyShared: true)->key_reference->get();

        $this->dispatch(new SignOutOfTunnelCommand('tunler'));

        $this->assertFalse($this->secrets->holds($reference));

        Http::assertNothingSent();
    }

    public function test_the_key_is_erased_here_also_when_the_server_does_not_answer(): void
    {
        Http::fake([self::LOGOUT => Http::failedConnection()]);

        $reference = $this->signedIn('made-for-the-journal', isKeyShared: false)->key_reference->get();

        $this->dispatch(new SignOutOfTunnelCommand('tunler'));

        $this->assertFalse($this->secrets->holds($reference));
        $this->assertFalse(JournalTunnel::of('tunler')->isSignedIn());
    }

    public function test_a_new_sign_in_ends_the_old_secret_and_not_the_new_one(): void
    {
        Http::fake([self::LOGOUT => Http::response(status: 204)]);

        $this->signedIn('the-old-one', isKeyShared: false);
        $this->signedIn('the-new-one', isKeyShared: false);

        Http::assertSentCount(1);

        Http::assertSent(static fn (Request $request): bool => (
            $request->hasHeader('X-Tunler-Secret', 'the-old-one')
        ));
    }

    /**
     * The tunnel of Tunler, signed in to with the secret.
     */
    private function signedIn(string $secret, bool $isKeyShared): JournalTunnel
    {
        $details = new SignInDetails(new Some('smith'), new Some('tunler.example'));

        $this->dispatch(new SignInToTunnelCommand('tunler', new SignIn($secret, $details, $isKeyShared)));

        return JournalTunnel::of('tunler');
    }
}
