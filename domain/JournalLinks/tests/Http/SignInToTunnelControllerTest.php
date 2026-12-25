<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use Domain\JournalLinks\Http\Controllers\SignInToTunnelController;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Domain\Secrets\Commands\DeleteSecret\DeleteSecretCommand;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SignInToTunnelController::class)]
final class SignInToTunnelControllerTest extends EngineTestCase
{
    use SeedsSecrets;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_an_owner_signs_in_with_what_was_typed(): void
    {
        $this->actingOwner();

        $this->post($this->address(), ['answers' => ['authtoken' => 'typed-key']])->assertSessionHasNoErrors();

        $this->assertSame('typed-key', $this->keyOf(JournalTunnel::of('ngrok')));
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

    public function test_a_refused_value_stands_below_its_field_and_is_not_repeated(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->post($this->address(), ['answers' => ['authtoken' => 'two words']])->assertSessionHasErrors('authtoken');

        $this->assertStringNotContainsString('two words', json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    public function test_a_password_goes_to_the_server_as_it_was_typed_and_is_kept_nowhere(): void
    {
        $this->actingOwner();

        Http::fake([
            'https://tunnel.example/_tunler/version' => Http::response(['version' => 'v0.2.2']),
            'https://tunnel.example/_tunler/login' => Http::response(['secret' => 'made-for-the-journal']),
        ]);

        $this->post(route('journal-tunnels.sign-in', 'tunler'), ['answers' => [
            'server' => 'tunnel.example',
            'username' => 'smith',
            'password' => ' bikes and parts ',
        ]])->assertSessionHasNoErrors();

        Http::assertSent(static fn (Request $request): bool => (
            ($request->data()['password'] ?? '') === ' bikes and parts '
        ));

        $rows = json_encode(DB::table('journal_tunnels')->get(), JSON_THROW_ON_ERROR);

        $this->assertSame('made-for-the-journal', $this->keyOf(JournalTunnel::of('tunler')));
        $this->assertStringNotContainsString('bikes and parts', $rows);
        $this->assertStringNotContainsString('bikes and parts', json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    public function test_only_an_owner_opens_the_journal_to_the_outside(): void
    {
        $this->withExceptionHandling();

        $this->actingOwner();

        $this->actingAs($this->newActor())
            ->post($this->address(), ['answers' => ['authtoken' => 'typed-key']])
            ->assertForbidden();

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
