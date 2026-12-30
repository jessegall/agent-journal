<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Tunnels\Harbor;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

/**
 * A tunnel an extension brings is signed in to and opened as one of the journal's own, without a change to a page.
 */
#[TestSubject(Harbor::class)]
final class HarborTest extends EngineTestCase
{
    use MigratesFixtures;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();

        $this->fakeSecrets();
    }

    public function test_it_opens_at_its_own_address_once_its_owner_signed_in(): void
    {
        $opened = Process::describe()->output('the harbor is open at https://east.harbor.example')->runsFor(20);

        Process::fake(['*' => $opened]);

        $this->post(route('journal-tunnels.sign-in', 'harbor'), ['answers' => [
            'berth' => 'east',
            'pin' => '4711',
        ]])->assertSessionHasNoErrors();

        $keeper = $this->app->make(TunnelKeeper::class);

        $keeper->run();
        $keeper->run();
        $keeper->run();

        $tunnel = JournalTunnel::of('harbor');

        $this->assertSame('https://east.harbor.example', $tunnel->openAddress()->get());
        $this->assertFalse($tunnel->isAddressTemporary());

        // The program starts in the tunnel service, which is handed what to run.
        Process::assertRan(static function (PendingProcess $process): bool {
            $launch = json_decode($process->input, true, flags: JSON_THROW_ON_ERROR);

            return $launch['command'] === ['harbor', 'open', 'tunnel-door:54707']
                && $launch['environment']['HARBOR_KEY'] === 'key-of-east';
        });
    }

    public function test_its_form_shows_its_fields_and_a_refusal_repeats_nothing_that_was_typed(): void
    {
        $this->withExceptionHandling();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());

        $this->get('/settings/tunnels')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('tunnels.services.2.name', 'Harbor')
            ->where('tunnels.services.2.line', 'Your own berth')
            ->where('tunnels.services.2.form.fields.0.label', 'Berth')
            ->where('tunnels.services.2.form.fields.1.type', 'password')
            ->etc());

        $this->post(route('journal-tunnels.sign-in', 'harbor'), ['answers' => [
            'berth' => 'east',
            'pin' => 'my-real-pin',
        ]])->assertSessionHasErrors(['pin' => 'Wrong']);

        $this->assertStringNotContainsString('my-real-pin', json_encode(session()->all(), JSON_THROW_ON_ERROR));
        $this->assertDatabaseCount('journal_tunnels', 0);
    }

    public function test_a_tunnel_of_an_extension_that_is_gone_is_not_opened(): void
    {
        $this->withExceptionHandling();

        $this->post(route('journal-tunnels.sign-in', 'port'), ['answers' => []])->assertSessionHasErrors();

        $this->assertDatabaseCount('journal_tunnels', 0);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
