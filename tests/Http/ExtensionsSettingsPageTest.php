<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\CommandBus;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Extensions\Commands\KeepExtensionData\KeepExtensionDataCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\ExtensionFetchNotes;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\FitFile;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Git\Dto\RepositoryLink;
use App\Engine\Options\Some;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Updates\SharedFileReader;
use App\Http\Pages\Settings\ExtensionsSettingsPage;
use Carbon\CarbonImmutable;
use Domain\Memory\MemoryDomain;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Engine\Extensions\HandsOverExtensions;
use Tests\Engine\Extensions\SeedsExtensions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\SwitchesPages;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(ExtensionsSettingsPage::class)]
final class ExtensionsSettingsPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use HandsOverExtensions;
    use SeedsExtensions;
    use SwitchesPages;
    use WritesUpdaterReports;

    /**
     * The most queries the page runs, however many extensions there are.
     */
    private const int MOST_QUERIES = 20;

    public function test_it_lists_what_is_installed_and_leaves_out_what_was_only_looked_at(): void
    {
        $this->actingOwner();
        $this->reportFolder();

        $installed = $this->keptVersion('box-labels');

        $this->keptVersion('old-plan');

        $this->installsList(['box-labels' => $installed]);

        $namesBoxLabelsAlone = $this->namesBoxLabelsAlone(...);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', SettingGroup::Extensions->value)
            ->where('sectionComponent.path', 'pages/settings/partials/ExtensionList')
            ->where('extensions.installed', $namesBoxLabelsAlone)
            ->has('extensions.kept', 0)
            ->where('extensionFetch', null)
            ->etc());
    }

    public function test_one_kept_extension_and_ten_are_read_with_the_same_queries_and_file_reads(): void
    {
        $this->actingOwner();
        $this->reportFolder();
        $this->writeReport('status', "running=no\n");

        $files = new class extends Filesystem
        {
            public int $listReads = 0;

            public int $statusReads = 0;

            public function exists($path): bool
            {
                return str_ends_with($path, ExtensionList::FILE) || parent::exists($path);
            }

            public function json($path, $flags = 0, $lock = false): array
            {
                $this->listReads++;

                return ['extensions' => []];
            }

            public function get($path, $lock = false): string
            {
                $this->statusReads += (int) str_ends_with($path, '/reports/status');

                return parent::get($path, $lock);
            }
        };

        foreach ([ExtensionList::class, SharedFileReader::class] as $reader) {
            $this->app->when($reader)->needs(Filesystem::class)->give(static fn (): Filesystem => $files);
        }

        $read = function () use ($files): array {
            $this->app->forgetScopedInstances();

            $this->actingOwner();

            $files->listReads = 0;
            $files->statusReads = 0;

            $queries = $this->questionsOf(fn () => $this->get(route('settings.extensions'))->assertOk());

            return [count($queries), $files->listReads, $files->statusReads];
        };

        $this->keepOneMore('ext-0');

        $one = $read();

        foreach (range(1, 9) as $number) {
            $this->keepOneMore("ext-{$number}");
        }

        $ten = $read();

        $this->assertSame($one, $ten);
    }

    private function keepOneMore(string $key): void
    {
        $this->installVersion($this->keptVersion($key)->id);

        $extension = Extension::query()->forPackage("acme/{$key}")->firstOrFail();

        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));
    }

    public function test_a_package_of_composer_that_does_not_fit_is_named_with_what_it_misses_until_it_fits(): void
    {
        $this->actingOwner();
        $this->beforeApplicationDestroyed(static fn (): bool => File::delete(base_path(FitFile::FILE)));

        $verdicts = $this->app->make(FitFile::class);
        $fault = new Some('NavigationCountSource::countsFor');

        $verdicts->keep('acme/box-labels', 'one', isFromComposer: true, fault: $fault);

        $line = __('core.pages.settings.extensions.status.doesnt_fit', ['missing' => 'NavigationCountSource::countsFor']);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('extensions.installed', 1)
            ->where('extensions.installed.0.name', 'acme/box-labels')
            ->where('extensions.installed.0.line', $line)
            ->where('extensions.installed.0.href', null)
            ->where('extensions.installed.0.switch', null)
            ->where('extensions.installed.0.menu', null)
            ->etc());

        $verdicts->keep('acme/box-labels', 'two', isFromComposer: true);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('extensions.installed', 0)
            ->etc());
    }

    public function test_previews_never_take_the_place_of_an_installed_or_a_kept_extension(): void
    {
        $this->actingOwner();

        $this->reportFolder();

        foreach (range(100, 299) as $preview) {
            $this->keptVersion("aaa-{$preview}");
        }

        $kept = $this->keptVersion('kept-one');

        $this->installVersion($kept->id);

        $this->dispatch(new KeepExtensionDataCommand(
            Extension::query()->forPackage('acme/kept-one')->firstOrFail()->id,
            CarbonImmutable::now(),
        ));

        $installed = $this->keptVersion('zulu');

        $this->installsList(['zulu' => $installed]);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('extensions.installed', 1)
            ->where('extensions.installed.0.name', 'Zulu')
            ->has('extensions.kept', 1)
            ->where('extensions.kept.0.name', 'Kept One')
            ->etc());
    }

    public function test_a_later_preview_never_takes_over_the_link_of_the_install_that_runs(): void
    {
        $this->actingOwner();

        $this->reportFolder();

        $running = $this->keptVersion('box-labels');

        $this->keptVersion('box-labels', digest: 'second');

        $id = Str::lower($running->id);

        $this->writeReport('status', "change=install\nid={$id}\nrunning=yes\nresult=running\nbeat=".time()."\n");

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.installed.0.href', route('settings.extensions.versions', ['version' => $running->id], false))
            ->etc());
    }

    public function test_install_again_offers_the_version_installed_last_not_one_that_failed(): void
    {
        $this->actingOwner();

        $this->reportFolder();

        $good = $this->keptVersion('box-labels');

        $this->installVersion($good->id);

        $failed = $this->keptVersion('box-labels', digest: 'second');

        $this->travel(1)->minutes();

        $this->handOverVersion($failed->id);

        $extension = Extension::query()->sole();

        $this->dispatch(new KeepExtensionDataCommand($extension->id, CarbonImmutable::now()));

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('extensions.kept.0.actions.forms', 2)
            ->where('extensions.kept.0.actions.forms.0.url', static fn (string $url): bool => str_contains($url, $good->id))
            ->where('extensions.kept.0.actions.forms.1.url', static fn (string $url): bool => str_contains($url, $extension->id))
            ->etc());
    }

    public function test_an_installed_extension_has_a_switch_that_says_what_stops(): void
    {
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => MemoryDomain::class,
        ]);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.installed.0.switch.isOn', true)
            ->has('extensions.installed.0.switch.stoppingLines', 1)
            ->where('extensions.installed.0.menu.mark', 'extension/'.Extension::query()->sole()->id)
            ->has('extensions.installed.0.actions.buttons', 0)
            ->etc());
    }

    public function test_a_look_that_found_nothing_says_so(): void
    {
        $owner = $this->actingOwner();
        $link = RepositoryLink::read('wren/ticket-board')->get();

        $this->app->make(ExtensionFetchNotes::class)->missing($owner->actorId(), $link);

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensionFetch.state', 'missing')
            ->has('extensionFetch.accounts', 0)
            ->etc());
    }

    public function test_the_answer_to_a_second_look_at_a_link_says_it_is_being_looked_at(): void
    {
        $owner = $this->actingOwner();
        $link = RepositoryLink::read('wren/ticket-board')->get();
        $notes = $this->app->make(ExtensionFetchNotes::class);

        $notes->found($owner->actorId(), $link, '01hzzzzzzzzzzzzzzzzzzzzzzz', new Some('first'));

        Queue::fake();

        $shown = $this->openWhole(route('settings.extensions', absolute: false));

        $this->app->forgetScopedInstances();

        $values = [
            'link' => 'wren/ticket-board',
            'asked' => 'second',
        ];

        $fetch = $this->press($shown, 'post', $shown['props']['extensionField']['fetchUrl'], $values)
            ->assertOk()
            ->json('props.extensionFetch');

        $this->assertSame(['looking', 'second', null], [$fetch['state'], $fetch['asked'], $fetch['href']]);

        $notes->found($owner->actorId(), $link, '01hzzzzzzzzzzzzzzzzzzzzzzz', new Some('first'));

        $this->assertSame('second', $notes->of($owner->actorId())->get()->asked->get());
        $this->assertSame('looking', $notes->of($owner->actorId())->get()->state->value);
    }

    public function test_one_that_is_not_an_owner_finds_no_page(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.extensions'))->assertNotFound();
    }

    public function test_the_same_number_of_queries_read_one_extension_and_ten(): void
    {
        $this->actingOwner();

        $this->installsList(['ext-0' => $this->keptVersion('ext-0')]);
        $this->get(route('settings.extensions'))->assertOk();

        $one = $this->questionsOf(fn () => $this->get(route('settings.extensions'))->assertOk());

        foreach (range(1, 9) as $number) {
            $this->keptVersion("ext-{$number}");
        }

        $ten = $this->questionsOf(fn () => $this->get(route('settings.extensions'))->assertOk());

        $this->assertCount(count($one), $ten);
        $this->assertLessThanOrEqual(self::MOST_QUERIES, count($ten));
    }

    public function test_the_answer_to_the_switch_shows_it_as_it_is_now_before_any_reload(): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $this->actingOwner();

        $version = $this->keptVersion('box-labels');

        $this->installsList(['box-labels' => $version], domains: ['box-labels' => MemoryDomain::class]);

        $shown = $this->openWhole(route('settings.extensions'));

        $off = $this->press($shown, 'post', data_get($shown, 'props.extensions.installed.0.switch.action.href'));
        $on = $this->press($shown, 'post', data_get($off->json(), 'props.extensions.installed.0.switch.action.href'));

        $this->assertFalse($off->json('props.extensions.installed.0.switch.isOn'));
        $this->assertTrue($on->json('props.extensions.installed.0.switch.isOn'));
        $this->assertArrayHasKey('navigation', $off->json('liveProps'));
    }

    public function test_a_row_that_is_being_uninstalled_has_no_switch_and_no_menu(): void
    {
        $this->actingOwner();

        $this->installsList(['box-labels' => $this->keptVersion('box-labels')], domains: [
            'box-labels' => MemoryDomain::class,
        ]);

        $extension = Extension::query()->sole();

        config(['journal.updates.folder' => sys_get_temp_dir().'/journal-removal-'.$extension->id]);

        $this->dispatch(new UninstallExtensionCommand($extension->id, false, true));

        $this->get(route('settings.extensions'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('extensions.installed.0.line', __('core.pages.settings.extensions.status.uninstalling'))
            ->where('extensions.installed.0.switch', null)
            ->where('extensions.installed.0.menu', null)
            ->etc());
    }

    /**
     * Whether the list names Box Labels and nothing else; another name shows in the failure.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return bool
     */
    private function namesBoxLabelsAlone(Collection $rows): bool
    {
        $this->assertSame(['Box Labels'], $rows->pluck('name')->all());

        return true;
    }
}
