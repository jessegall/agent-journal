<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Data\ExtensionDomainData;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Options\Some;
use App\Http\Pages\Settings\ExtensionVersionSettingsPage;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionVersionSettingsPage::class)]
final class ExtensionVersionSettingsPageTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsExtensions;
    use WritesUpdaterReports;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_one_that_fits_says_what_it_does_and_changes_and_offers_the_install(): void
    {
        $this->actingOwner();

        $facts = ExtensionFacts::from([
            'description' => 'Teams of agents',
            'authors' => ['Wren'],
            'license' => 'MIT',
            'tools' => ['teams_create', 'teams_index'],
            'tables' => ['ticket_board_teams'],
            'domainTexts' => [
                new ExtensionDomainData('Teams', new Some('Keeps who works with whom')),
                new ExtensionDomainData('Rounds', new Some('Teams of agents')),
            ],
        ]);

        $version = $this->keptVersion('ticket-board', $facts);

        $this->get(route('settings.extensions.versions', ['version' => $version->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/Index')
                ->where('sectionComponent.path', 'pages/settings/partials/ExtensionLook')
                ->where('section.isHeadless', true)
                ->where('look.frame.line', 'Teams of agents')
                ->where('look.frame.repository', 'acme/ticket-board')
                ->where('look.frame.isFitting', true)
                ->where('look.does', ['Keeps who works with whom'])
                ->where('look.changes', [trans_choice('core.pages.settings.extensions.change.tools', 2)])
                ->where('look.frame.details', fn ($rows) => collect($rows)->pluck('value')
                    ->contains('Create teams, List teams'))
                ->where('look.refusals', [])
                ->has('extensionInstall.install')
                ->has('extensionInstall.forms', 1)
                ->where('extensionInstall.forms.0.description', static fn (string $text): bool => str_contains(
                    $text,
                    'github.com/acme',
                ))
                ->etc());
    }

    public function test_an_update_says_what_runs_and_whether_tables_change(): void
    {
        $this->actingOwner();
        $running = $this->keptVersion('box-labels');
        $newer = $this->keptVersion('box-labels', ExtensionFacts::from(['migrations' => ['add_a_column']]), digest: 'b');
        $this->installsList(['box-labels' => $running]);

        $this->get(route('settings.extensions.versions', ['version' => $newer->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('look.frame.details.0.value', '1.0.0')
                ->where('look.frame.details.1.value', __('core.pages.settings.extensions.tables_change'))
                ->etc());
    }

    public function test_a_version_on_its_way_over_another_says_it_is_updating(): void
    {
        $this->actingOwner();
        $this->reportFolder();
        $running = $this->keptVersion('box-labels');
        $newer = $this->keptVersion('box-labels', digest: 'b');
        $this->installsList(['box-labels' => $running]);
        $id = Str::lower($newer->id);
        $this->writeReport('status', "change=install\nid={$id}\nrunning=yes\nresult=running\nstep=build\n"
            .'beat='.time()."\nstarted=".time()."\n");

        $title = __('core.pages.settings.extensions.run.update_title', ['name' => 'Box Labels']);

        $this->get(route('settings.extensions.versions', ['version' => $newer->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('extensionInstall.run.title', $title)
                ->etc());
    }

    public function test_one_that_does_not_fit_says_every_reason_and_offers_no_install(): void
    {
        $this->actingOwner();

        $refusals = [
            [
                'type' => 'replaces_screens',
                'about' => null,
            ],
            [
                'type' => 'domain_missing',
                'about' => 'Box labels',
            ],
        ];

        $version = $this->keptVersion('box-labels', refusals: $refusals);

        $this->get(route('settings.extensions.versions', ['version' => $version->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('look.refusals', 2)
                ->where('look.frame.isFitting', false)
                ->where('extensionInstall.install', null)
                ->has('extensionInstall.forms', 0)
                ->etc());
    }

    public function test_one_that_runs_opens_its_setup_until_the_owner_began_it(): void
    {
        $this->actingOwner();

        $version = $this->keptVersion('test-extension');

        $this->installsList(['test-extension' => $version], domains: ['test-extension' => TestExtensionDomain::class]);

        $address = route('settings.extensions.versions', ['version' => $version->id]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensionInstall.opensSetup', true)
            ->where('extensionInstall.installedHref', route('test-notes.setup.writing'))
            ->etc());

        $this->get(route('test-notes.setup.writing'));

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensionInstall.opensSetup', false)
            ->where('extensionInstall.installedHref', route('settings.extensions.show', $version->extensionId, false))
            ->etc());
    }

    public function test_a_version_that_is_gone_is_no_page(): void
    {
        $this->actingOwner();

        $this->withExceptionHandling();

        $address = route('settings.extensions.versions', ['version' => '01hzzzzzzzzzzzzzzzzzzzzzzz']);

        $this->get($address)->assertNotFound();
    }

    public function test_one_that_is_not_an_owner_finds_no_page(): void
    {
        $version = $this->keptVersion('box-labels');

        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.extensions.versions', ['version' => $version->id]))->assertNotFound();
    }

    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
