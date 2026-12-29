<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\SetupRegistry;
use Domain\TestExtension\Http\Pages\Setup\NotesReadingSetupPage;
use Domain\TestExtension\Http\Pages\Setup\NotesWritingSetupPage;
use Domain\TestExtension\Setup\NotesSetup;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(NotesSetup::class)]
final class NotesSetupTest extends EngineTestCase
{
    use MigratesFixtures;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_a_setup_left_at_its_first_step_is_taken_up_again_and_ends_on_the_way_to_the_extension(): void
    {
        $this->actingOwner();

        $this->get(route('test-notes.setup.writing'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('test-notes/Setup')
            ->where('header.stage', 1)
            ->where('header.stageCount', 2)
            ->where('layout.primary.href', route('test-notes.setup.reading'))
            ->etc());

        $this->get(route('home'))->assertDontSee(route('test-notes.setup.writing'));

        $this->get(route('test-notes.setup.reading'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('layout.primary.href', route('setups.done', 'test-extension'))
            ->where('layout.back.href', static fn (string $href) => str_starts_with(
                $href,
                route('test-notes.setup.writing'),
            ))
            ->etc());

        $this->get(route('setups.done', 'test-extension'))->assertRedirect(route('settings.extensions'));

        $this->assertDatabaseHas('setup_runs', [
            'setup' => 'test-extension',
            'status' => SetupRunStatus::Completed->value,
        ]);
    }

    public function test_later_leaves_it_skipped_and_goes_on_to_the_extensions(): void
    {
        $this->actingOwner();

        $this->get(route('test-notes.setup.writing'));

        $this->post(route('setups.update', 'test-extension'), ['change' => 'skip'])
            ->assertRedirect(route('settings.extensions'));

        $this->assertDatabaseHas('setup_runs', [
            'setup' => 'test-extension',
            'status' => SetupRunStatus::Skipped->value,
        ]);
    }

    public function test_one_that_is_not_an_owner_finds_no_step(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('test-notes.setup.writing'))->assertNotFound();
    }

    public function test_the_settings_offer_the_setup_to_owners_alone(): void
    {
        $this->actor();

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('setups.items', static fn (Collection $items) => ! $items->contains('key', 'test-extension'))
            ->etc());

        $this->actingOwner();

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('setups.items', static fn (Collection $items) => $items->contains('key', 'test-extension'))
            ->etc());
    }

    public function test_switched_off_halfway_no_page_of_it_opens_and_nobody_is_sent_there(): void
    {
        $this->actingOwner();
        $this->withExceptionHandling();
        $this->get(route('test-notes.setup.writing'));

        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->dispatch(new UpdateDomainSwitchCommand('test-extension', UpdateDomainSwitchData::new(false)));

        $this->restartDomains();

        // A server starts its workers anew after a switch, and routes follow the pages of the running domains.
        $pages = $this->app->make(Journal::class)->pages()->names();

        $this->assertNotContains(NotesWritingSetupPage::class, $pages);
        $this->assertNotContains(NotesReadingSetupPage::class, $pages);
        $this->assertTrue($this->app->make(SetupRegistry::class)->find('test-extension')->isEmpty());

        $this->get(route('home'))->assertDontSee('/test-notes/setup');
        $this->get('/setups/test-extension/done')->assertNotFound();
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
