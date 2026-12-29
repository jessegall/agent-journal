<?php

declare(strict_types=1);

namespace Tests\Http\Packages;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Scripts\ScriptsDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Http\Pages\NotesIndexPage;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The domain of a Composer package runs as one of the journal's own once config/journal.php lists it.
 */
#[TestSubject(NotesIndexPage::class)]
final class NotesIndexPageTest extends EngineTestCase
{
    public function test_a_note_made_with_the_form_shows_on_the_page(): void
    {
        $this->migrateNotes();

        $this->actor();

        $this->post(ReaderActionAddress::withoutRecord(CreateTestNoteCommand::class), ['title' => 'Buy milk'])
            ->assertSessionHasNoErrors();

        $this->get('/test-notes')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Notes')
            ->where('frame.forms.0.dialog.key', DialogReferenceData::to(CreateTestNoteCommand::class)->key)
            ->where('frame.topComponent.owner', 'TestExtension')
            ->where('frame.topComponent.path', 'components/notes/NewestNote')
            ->has('results.items', 1)
            ->where('results.items.0.label', 'Buy milk')
            ->where('notes', ['Buy milk']));
    }

    public function test_the_domain_the_package_disables_is_gone_until_the_package_is_switched_off(): void
    {
        $this->migrateNotes();
        $this->withExceptionHandling();

        $this->actor();

        $this->get('/scripts')->assertNotFound();
        $this->get('/settings/domains/scripts')->assertNotFound();

        $this->get('/settings')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.1.links', static fn (Collection $links): bool => ! self::names($links, 'scripts'))
            ->where('sectionGroups.2.links', static fn (Collection $links): bool => (
                self::names($links, 'test_extension')
            ))
            ->etc());

        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->assertSettingsSayWhatStays();

        $this->dispatch(new UpdateDomainSwitchCommand('test-extension', UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertSettingsSayWhatStays();

        $domains = $this->app->make(DomainRegistry::class);

        $this->assertTrue($domains->runs(ScriptsDomain::class));
        $this->assertTrue($domains->isSwitchable(new ScriptsDomain()));
    }

    public function test_the_words_of_the_package_replace_those_of_the_journal(): void
    {
        $this->assertSame('Conversations', __('chat.navigation.label.chats'));
        $this->assertSame('Notes', __('test_extension.navigation.label'));
    }

    /**
     * Makes the table of the package, which the database of the other tests has not.
     */
    private function migrateNotes(): void
    {
        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    /**
     * Asserts that the switch of the package says what of it stays while it is off and which journal it was made for,
     * and that of a domain does not.
     */
    private function assertSettingsSayWhatStays(): void
    {
        $line = __('core.pages.settings.domain_switch.package_line');
        $madeFor = __('core.pages.settings.domain_switch.made_for', ['commit' => '05bb2cb']);

        $this->get('/settings/domains/test-extension')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainSwitch.line', static fn (string $shown): bool => str_ends_with($shown, "{$line} {$madeFor}"))
            ->etc());

        $this->get('/settings/domains/memory')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainSwitch.line', static fn (string $shown): bool => ! str_contains($shown, $line))
            ->etc());
    }

    /**
     * Whether one of the links has the title of the domain.
     *
     * @param  Collection<int, array{label: string}>  $links
     * @param  string  $domain  the name of its language file
     * @return bool
     */
    private static function names(Collection $links, string $domain): bool
    {
        return $links->pluck('label')->contains(__("{$domain}.domain.title"));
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
