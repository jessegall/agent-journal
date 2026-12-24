<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Http\Controllers\UpdateTunnelAccessController;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Domain\Secrets\Contracts\SecretsApi;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(UpdateTunnelAccessController::class)]
final class UpdateTunnelAccessControllerTest extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_an_owner_gives_the_server_and_the_key(): void
    {
        $this->actingOwner();

        $this->post($this->address(), ['server' => 'tunler.example.com', 'key' => 'typed-key'])->assertRedirect();

        $tunnel = JournalTunnel::of(TunnelProvider::Tunler);

        $this->assertSame('tunler.example.com', $tunnel->server->get());
        $this->assertSame('typed-key', $this->keyOf($tunnel));
    }

    public function test_a_saved_secret_of_the_owner_becomes_the_key(): void
    {
        $owner = $this->actingOwner();

        $this->mock(SecretsApi::class)
            ->expects('valueOf')
            ->with('[[secret:01saved]]', $owner->actorId())
            ->andReturn(new Some('saved-key'));

        $this->post($this->address(), ['secret' => '[[secret:01saved]]'])->assertRedirect();

        $this->assertSame('saved-key', $this->keyOf(JournalTunnel::of(TunnelProvider::Tunler)));
    }

    public function test_a_secret_that_is_gone_is_refused(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->mock(SecretsApi::class)->allows('valueOf')->andReturn(new None());

        $this->post($this->address(), ['secret' => '[[secret:01gone]]'])->assertSessionHasErrors('key');

        $this->assertTrue($this->savedTunnel()->isEmpty());
    }

    public function test_a_refused_value_stands_below_its_field_and_is_not_repeated(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->post($this->address(), ['key' => 'two words'])->assertSessionHasErrors('key');

        $this->assertStringNotContainsString('two words', json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    public function test_only_an_owner_opens_the_journal_to_the_outside(): void
    {
        $this->withExceptionHandling();
        $this->actingOwner();

        $this->actingAs($this->newActor())->post($this->address(), ['key' => 'typed-key'])->assertForbidden();

        $this->assertTrue($this->savedTunnel()->isEmpty());
    }

    /**
     * Where the access of Tunler is sent.
     */
    private function address(): string
    {
        return route('journal-tunnels.update', TunnelProvider::Tunler);
    }

    /**
     * The tunnel of Tunler, once something of it was kept.
     *
     * @return Option<JournalTunnel>
     */
    private function savedTunnel(): Option
    {
        return JournalTunnel::query()->forProvider(TunnelProvider::Tunler)->option();
    }

    /**
     * The key the tunnel is opened with.
     */
    private function keyOf(JournalTunnel $tunnel): string
    {
        return $this->app->make(TunnelKeySafe::class)->open($tunnel);
    }
}
