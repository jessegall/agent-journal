<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\ExtensionFit;
use App\Engine\Extensions\Fit\FitFile;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionFit::class)]
final class ExtensionFitTest extends EngineTestCase
{
    private const string FITTING = 'class BoxLabelsDomain {}';

    private const string BROKEN = 'class BoxLabelsDomain implements \App\Engine\Domains\Contracts\NavigationCountSource'
        .' { public function routes(): array { return []; } }';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        self::clear();

        parent::setUp();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        self::clear();

        parent::tearDown();
    }

    public function test_the_journal_starts_without_the_extension_that_does_not_fit_and_takes_it_back_once_it_does(): void
    {
        $this->install('box-labels', 'one', self::BROKEN);
        $this->install('shelves', 'one', 'class ShelvesDomain {}');

        $config = $this->start();
        $list = $this->app->make(ExtensionList::class);

        $this->assertSame(['acme/shelves'], array_column($list->active(), 'package'));
        $this->assertSame(['Domain\Shelves\ShelvesDomain'], $config->get('journal.domains'));

        $this->assertStringContainsString(
            'NavigationCountSource::countsFor',
            $list->installedAs('acme/box-labels')->get()->leftOut->get(),
        );

        $this->assertDirectoryExists(base_path('vendor/acme/box-labels'));

        $this->install('box-labels', 'two', self::FITTING);
        $this->start();

        $this->assertSame(
            ['acme/box-labels', 'acme/shelves'],
            array_column($this->app->make(ExtensionList::class)->active(), 'package'),
        );
    }

    /**
     * Takes away what the test put in the journal, also what a run that was killed left, before the journal boots with
     * it. No app is there then, so it takes no facade.
     */
    private static function clear(): void
    {
        $files = new Filesystem();
        $root = dirname(__DIR__, 3);

        $files->deleteDirectory("{$root}/vendor/acme");
        $files->delete(["{$root}/".ExtensionList::FILE, "{$root}/".FitFile::FILE]);
    }

    /**
     * @return Repository
     */
    private function start(): Repository
    {
        $config = new \Illuminate\Config\Repository(['journal' => ['domains' => []]]);
        $loader = new ClassLoader();

        $this->app->make(ExtensionFit::class)->apply($loader, $config);
        $this->app->make(ExtensionList::class)->register($loader, $config);

        return $config;
    }

    /**
     * @param  string  $name
     * @param  string  $commit
     * @param  string  $class
     * @return void
     */
    private function install(string $name, string $commit, string $class): void
    {
        $domain = str_replace(' ', '', ucwords(str_replace('-', ' ', $name)));
        $folder = base_path("vendor/acme/{$name}/src");

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/{$domain}Domain.php", "<?php\nnamespace Domain\\{$domain};\n{$class}\n");

        $listed = File::exists(base_path(ExtensionList::FILE))
            ? File::json(base_path(ExtensionList::FILE))['extensions']
            : [];

        $others = array_values(array_filter($listed, static fn (array $one): bool => $one['package'] !== "acme/{$name}"));

        $entry = [
            'package' => "acme/{$name}",
            'domains' => ["Domain\\{$domain}\\{$domain}Domain"],
            'version' => '1.0.0',
            'commit' => $commit,
            'leftOut' => '',
        ];

        $all = [...$others, $entry];

        usort($all, static fn (array $first, array $second): int => $first['package'] <=> $second['package']);

        File::ensureDirectoryExists(base_path('extensions'));

        File::put(base_path(ExtensionList::FILE), json_encode(['extensions' => $all], JSON_THROW_ON_ERROR));
    }
}
