<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\ExtensionList;
use App\Engine\Extensions\Fit\ExtensionFit;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionFit::class)]
final class ExtensionFitTest extends EngineTestCase
{
    private const string FITTING = 'class BoxLabelsDomain {}';

    private const string BROKEN = 'class BoxLabelsDomain implements \App\Engine\Domains\Contracts\NavigationCountSource'
        .' { public function routes(): array { return []; } }';

    public function test_the_journal_starts_without_the_extension_that_does_not_fit_and_takes_it_back_once_it_does(): void
    {
        $root = base_path();
        $fixture = sys_get_temp_dir().'/extension-fit-'.Str::random(8);

        try {
            File::ensureDirectoryExists("{$fixture}/vendor");
            File::link("{$root}/app", "{$fixture}/app");
            File::link("{$root}/vendor/autoload.php", "{$fixture}/vendor/autoload.php");

            $this->app->setBasePath($fixture);
            $this->checkExtensionFit();
        } finally {
            $this->app->setBasePath($root);
            File::deleteDirectory($fixture);
        }
    }

    /**
     * Checks that an incompatible extension stays installed and returns when its code is repaired.
     */
    private function checkExtensionFit(): void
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
