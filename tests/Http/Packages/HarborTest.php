<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use Domain\JournalLinks\Commands\ChooseTunnel\ChooseTunnelCommand;
use Domain\JournalLinks\Models\JournalTunnel;
use Domain\JournalLinks\Tunnels\TunnelKeeper;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Tunnels\Harbor;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * A tunnel an extension brings is signed in to and opened as one of the journal's own, without a change to a page.
 */
#[Tests(Harbor::class)]
final class HarborTest extends EngineTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingOwner();
        $this->fakeSecrets();
    }

    public function test_it_opens_at_its_own_address_once_its_owner_signed_in(): void
    {
        Process::fake(['*' => Process::describe()->output('the harbor is open')->runsFor(20)]);

        $this->post(route('journal-tunnels.sign-in', 'harbor'), ['answers' => [
            'berth' => 'east',
            'pin' => '4711',
        ]])->assertSessionHasNoErrors();

        $this->dispatch(new ChooseTunnelCommand('harbor'));

        $keeper = $this->app->make(TunnelKeeper::class);

        $keeper->run();
        $keeper->run();
        $keeper->run();

        $tunnel = JournalTunnel::of('harbor');

        $this->assertSame('https://east.harbor.example', $tunnel->openAddress()->get());
        $this->assertFalse($tunnel->isAddressTemporary());

        Process::assertRan(static fn (PendingProcess $process): bool => (
            $process->command === ['harbor', 'open', 'web:54707']
            && $process->environment['HARBOR_KEY'] === 'key-of-east'
        ));
    }

    public function test_its_form_shows_its_fields_and_a_refusal_repeats_nothing_that_was_typed(): void
    {
        $this->withExceptionHandling();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);

        $this->dispatch(new ChooseTunnelCommand('harbor'));

        $this->get('/settings/domains/journal-links')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('settingsBlock.signIn.form.fields.0.label', 'Berth')
            ->where('settingsBlock.signIn.form.fields.1.type', 'password')
            ->etc());

        $this->post(route('journal-tunnels.sign-in', 'harbor'), ['answers' => [
            'berth' => 'east',
            'pin' => 'my-real-pin',
        ]])->assertSessionHasErrors(['pin' => 'Wrong']);

        $this->assertStringNotContainsString('my-real-pin', json_encode(session()->all(), JSON_THROW_ON_ERROR));
        $this->assertFalse(JournalTunnel::of('harbor')->isSignedIn());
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
