<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Data\ExtensionMenuRowData;
use App\Engine\Options\Some;
use App\Http\Pages\Settings\ExtensionVersionSettingsPage;
use Domain\TestExtension\TestExtensionDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ExtensionVersionSettingsPage::class)]
final class ExtensionVersionSettingsPageTest extends EngineTestCase
{
    use MigratesFixtures;
    use SeedsExtensions;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_one_that_fits_shows_what_it_adds_and_offers_the_install(): void
    {
        $this->actingOwner();

        $facts = ExtensionFacts::from([
            'description' => new Some('Teams of agents'),
            'authors' => ['Wren'],
            'tools' => ['teams_create'],
            'tables' => ['ticket_board_teams'],
            'navigation' => [new ExtensionMenuRowData('teams.index', 'Teams')],
        ]);

        $version = $this->keptVersion('ticket-board', $facts);

        $this->get(route('settings.extensions.versions', ['version' => $version->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/Index')
                ->where('sectionComponent.path', 'pages/settings/partials/ExtensionLook')
                ->where('section.line', 'Teams of agents')
                ->where('look.refusals', [])
                ->has('look.adds', 3)
                ->where('look.menu', fn ($rows) => collect($rows)->where('isNew', true)->pluck('label')->all() === [
                    'Teams',
                ])
                ->where('look.menu', fn ($rows) => collect($rows)->search(fn ($row) => $row['isNew']) < count($rows) - 1)
                ->where('look.noteText', fn (string $text) => str_contains($text, 'github.com/acme'))
                ->has('extensionInstall.install')
                ->has('extensionInstall.forms', 1)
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
