<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\FitFile;
use Closure;
use Composer\Autoload\ClassLoader;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Foundation;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Inertia\Testing\AssertableInertia;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Log\NullLogger;
use Spatie\LaravelData\Support\DataContainer;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(ExtensionList::class)]
final class ExtensionListTest extends EngineTestCase
{
    use MigratesFixtures;

    private const string FIRST = '{"package":"journal/test-extension",'
        .'"domain":"Domain\\\\TestExtension\\\\TestExtensionDomain","version":"v1","commit":"abc"}';

    private const string SECOND = '{"package":"acme/box-labels",'
        .'"domain":"Domain\\\\BoxLabels\\\\BoxLabelsDomain","version":"v2","commit":"def","leftOut":""}';

    private const string BUNDLE = '{"package":"journal/library","domains":['
        .'"Library\\\\Shelves\\\\ShelvesDomain",'
        .'"Library\\\\Loans\\\\LoansDomain"],"version":"v1","commit":"abc"}';

    private const string OF_A_MAKER = '{"package":"acme/library","domains":['
        .'"Acme\\\\Library\\\\Shelves\\\\ShelvesDomain"],"version":"v1","commit":"abc"}';

    private const string LEFT_OUT = '{"package":"acme/old","domain":"Domain\\\\Old\\\\OldDomain",'
        .'"version":"v1","commit":"abc","leftOut":"Needs a newer journal"}';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_every_extension_of_the_file_takes_part(): void
    {
        $active = $this->listWith([self::FIRST, self::SECOND])->active();

        $this->assertSame(['journal/test-extension', 'acme/box-labels'], $this->packagesOf($active));

        $this->assertSame(
            ['Domain\\BoxLabels\\' => base_path('vendor/acme/box-labels/src')],
            $active[1]->domainFolders(),
        );
    }

    public function test_the_folders_of_one_whose_namespace_begins_with_its_maker(): void
    {
        $active = $this->listWith([self::OF_A_MAKER])->active();

        $this->assertSame(
            ['Acme\\Library\\Shelves\\' => base_path('vendor/acme/library/domain/Shelves/src')],
            $active[0]->domainFolders(),
        );

        $this->assertSame(['Acme\\Library\\' => base_path('vendor/acme/library/src')], $active[0]->extensionFolders());
        $this->assertSame('Acme\\Library\\LibraryExtension', $active[0]->extensionClass()->get());
    }

    public function test_one_the_build_left_out_takes_no_part(): void
    {
        $active = $this->listWith([self::LEFT_OUT, self::SECOND])->active();

        $this->assertSame(['acme/box-labels'], $this->packagesOf($active));
    }

    #[TestWith(['all', []])]
    #[TestWith(['journal/test-extension', ['acme/box-labels']])]
    #[TestWith(['journal/test-extension, acme/box-labels', []])]
    #[TestWith(['', ['journal/test-extension', 'acme/box-labels']])]
    public function test_one_switched_off_from_outside_takes_no_part(string $off, array $packages): void
    {
        $this->assertSame($packages, $this->packagesOf($this->listWith([self::FIRST, self::SECOND], $off)->active()));
    }

    #[TestWith(['not json'])]
    #[TestWith(['{"extensions":"none"}'])]
    #[TestWith(['{"extensions":[{"package":"../up","domain":"Domain\\\\A\\\\ADomain","version":"1","commit":"a"}]}'])]
    public function test_a_broken_file_gives_no_extension(string $contents): void
    {
        $this->assertSame([], $this->listReading($contents)->active());
    }

    public function test_the_list_is_read_with_nothing_the_application_has_to_build(): void
    {
        $list = $this->listWith([self::FIRST]);
        $built = [];

        DataContainer::get()->reset();

        $this->app->beforeResolving(static function (string $abstract) use (&$built): void {
            $built[] = $abstract;
        });

        $this->assertSame(['journal/test-extension'], $this->packagesOf($list->active()));
        $this->assertSame([], $built);
    }

    public function test_a_missing_file_gives_no_extension(): void
    {
        $files = $this->createStub(Filesystem::class);

        $files->method('exists')->willReturn(false);

        $list = new ExtensionList($this->app, $files, new NullLogger(), new FitFile($files), '');

        $this->assertSame([], $list->active());
    }

    public function test_a_warning_waits_until_the_app_has_booted(): void
    {
        $waiting = [];
        $written = new TestHandler();
        $app = $this->createStub(Foundation\Application::class);

        $app->method('booted')->willReturnCallback(static function (Closure $once) use (&$waiting): void {
            $waiting[] = $once;
        });

        $files = $this->filesWith('not json');
        $list = new ExtensionList($app, $files, new Logger('test', [$written]), new FitFile($files), '');

        $this->assertSame([], $list->active());
        $this->assertSame([], $written->getRecords());

        $waiting[0]();

        $this->assertTrue($written->hasWarningRecords());
    }

    public function test_an_extension_gives_its_classes_its_domain_and_its_data_folder(): void
    {
        $loader = new ClassLoader();

        $config = new Repository([
            'journal' => ['domains' => []],
            'data' => ['structure_caching' => []],
        ]);

        $this->listReading('{"extensions":['.self::FIRST.']}')->register($loader, $config);

        $folder = base_path('vendor/journal/test-extension/src');

        $this->assertSame([TestExtensionDomain::class], $config->get('journal.domains'));
        $this->assertSame([$folder], $config->get('data.structure_caching.directories'));
        $this->assertSame([$folder], $loader->getPrefixesPsr4()['Domain\\TestExtension\\']);
    }

    public function test_an_extension_of_two_domains_gives_each_its_classes_and_its_extension_class(): void
    {
        $loader = new ClassLoader();

        $config = new Repository([
            'journal' => ['domains' => []],
            'data' => ['structure_caching' => []],
        ]);

        $this->listReading('{"extensions":['.self::BUNDLE.']}')->register($loader, $config);

        $folder = base_path('vendor/journal/library');

        $this->assertSame(
            ['Library\\Shelves\\ShelvesDomain', 'Library\\Loans\\LoansDomain'],
            $config->get('journal.domains'),
        );

        $this->assertSame(
            ["{$folder}/domain/Shelves/src", "{$folder}/domain/Loans/src"],
            $config->get('data.structure_caching.directories'),
        );

        $this->assertSame(["{$folder}/src"], $loader->getPrefixesPsr4()['Library\\']);

        $this->assertSame(
            ["{$folder}/domain/Loans/src"],
            $loader->getPrefixesPsr4()['Library\\Loans\\'],
        );
    }

    public function test_the_journal_runs_the_domain_of_an_extension_with_its_page(): void
    {
        $this->actor();

        $this->get(route('test-notes.index'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->etc());
    }

    public function test_settings_shows_an_extension_apart_from_the_features(): void
    {
        $this->actor();

        $this->get(route('settings'))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('sectionGroups.2.label', __('core.pages.settings.groups.extensions'))
            ->has('sectionGroups.2.links', 1)
            ->etc());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function prepareApplication(Application $app): void
    {
        $files = $this->filesWith('{"extensions":['.self::FIRST.']}');

        $app->when(ExtensionList::class)->needs(Filesystem::class)->give(static fn (): Filesystem => $files);
    }

    /**
     * The list whose file holds the entries.
     *
     * @param  list<string>  $entries
     * @param  string  $off
     * @return ExtensionList
     */
    private function listWith(array $entries, string $off = ''): ExtensionList
    {
        return $this->listReading('{"extensions":['.implode(',', $entries).']}', $off);
    }

    /**
     * The list whose file holds the text.
     */
    private function listReading(string $contents, string $off = ''): ExtensionList
    {
        $verdicts = new FitFile(new Filesystem());

        return new ExtensionList($this->app, $this->filesWith($contents), new NullLogger(), $verdicts, $off);
    }

    /**
     * A disk on which the list of extensions holds the text and the folders of the packages are there.
     */
    private function filesWith(string $contents): Filesystem
    {
        return new class($contents) extends Filesystem
        {
            public function __construct(private readonly string $contents) {}

            #[Override]
            public function exists($path): bool
            {
                return str_ends_with($path, ExtensionList::FILE) || parent::exists($path);
            }

            #[Override]
            public function get($path, $lock = false): string
            {
                if (str_ends_with($path, ExtensionList::FILE)) {
                    return $this->contents;
                }

                return parent::get($path, $lock);
            }

            #[Override]
            public function isDirectory($directory): bool
            {
                return str_contains($directory, '/vendor/journal/') || parent::isDirectory($directory);
            }
        };
    }

    /**
     * @param  list<InstalledExtension>  $extensions
     * @return list<string>
     */
    private function packagesOf(array $extensions): array
    {
        return array_map(static fn (InstalledExtension $extension): string => $extension->package, $extensions);
    }
}
